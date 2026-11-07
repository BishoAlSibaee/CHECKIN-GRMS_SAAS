package com.ratco.checkin.Classes;

import android.util.Log;

import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
import com.thingclips.smart.home.sdk.bean.scene.SceneCondition;
import com.thingclips.smart.home.sdk.bean.scene.SceneTask;
import com.thingclips.smart.home.sdk.bean.scene.condition.rule.BoolRule;
import com.thingclips.smart.home.sdk.bean.scene.condition.rule.EnumRule;
import com.thingclips.smart.home.sdk.bean.scene.dev.TaskListBean;
import com.thingclips.smart.home.sdk.callback.IThingResultCallback;
import com.thingclips.smart.sdk.api.IResultCallback;
import com.thingclips.smart.sdk.bean.DeviceBean;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;

/**
 * The scene that puts the power back: when the door of the room opens, or a motion sensor says that somebody is there, the power module is switched on.
 * It is made on the platform of the smart home (Tuya) and runs there, whatever the control device does or does not do: the control device only switches
 * the power off (the power scenario), so a guest who comes back is never left without power when the control device stops.
 * The scene is called <room>PowerOnScene; making it again replaces the one that is there (after a device was added or changed).
 */
public class PowerOnScene {
    private static final String DEFAULT_IMAGE = "https://images.tuyaeu.com/smart/rule/cover/starry.png";

    public interface Done {
        void finished(boolean ok, String message);
    }

    public static String sceneName(String prefix) {
        return prefix + "PowerOnScene";
    }

    /** one condition of the scene: a data point of a device and the value that triggers it */
    private static class Trigger {
        DeviceBean device;
        String dpId;
        boolean bool;
        String value;
        String what;
    }

    public static void make(HomeBean home, String prefix, List<DeviceBean> roomDevices, Done done) {
        DeviceBean power = null;
        List<DeviceBean> doors = new ArrayList<>();
        List<DeviceBean> motions = new ArrayList<>();
        for (DeviceBean d : roomDevices) {
            if (d == null || d.getName() == null) {
                continue;
            }
            if (DeviceNames.matches(d.getName(), prefix, "Power")) {
                power = d;
            } else if (DeviceNames.matches(d.getName(), prefix, "DoorSensor")) {
                doors.add(d);
            } else if (DeviceNames.matches(d.getName(), prefix, "MotionSensor")) {
                motions.add(d);
            }
        }
        if (power == null) {
            done.finished(false, "The room has no power module.");
            return;
        }
        if (doors.isEmpty() && motions.isEmpty()) {
            done.finished(false, "The room has no door sensor and no motion sensor: nothing can trigger the scene.");
            return;
        }
        final DeviceBean powerDevice = power;
        final List<Trigger> triggers = new ArrayList<>();
        final List<DeviceBean> sensors = new ArrayList<>(doors);
        sensors.addAll(motions);
        readSensors(sensors, 0, doors, triggers, () -> {
            if (triggers.isEmpty()) {
                done.finished(false, "The sensors of the room do not report a door state or a presence: the scene could not be made.");
                return;
            }
            removeOld(home, sceneName(prefix), () -> create(home, prefix, powerDevice, triggers, done), done);
        });
    }

    // what each sensor can say: the door (its state "open") and the presence (somebody / pir), read from the platform
    private static void readSensors(List<DeviceBean> sensors, int index, List<DeviceBean> doors, List<Trigger> out, Runnable next) {
        if (index >= sensors.size()) {
            next.run();
            return;
        }
        DeviceBean sensor = sensors.get(index);
        ThingHomeSdk.getSceneManagerInstance().getDeviceConditionOperationList(sensor.devId, new IThingResultCallback<List<TaskListBean>>() {
            @Override
            public void onSuccess(List<TaskListBean> result) {
                boolean isDoor = doors.contains(sensor);
                for (TaskListBean tb : result) {
                    String code = tb.getSchemaBean() == null || tb.getSchemaBean().code == null ? "" : tb.getSchemaBean().code;
                    if (isDoor && code.equals("doorcontact_state")) {
                        Trigger t = new Trigger();
                        t.device = sensor;
                        t.dpId = String.valueOf(tb.getDpId());
                        t.bool = true;
                        t.value = "true";
                        t.what = "door open";
                        out.add(t);
                    } else if (!isDoor && (code.equals("presence_state") || code.equals("pir"))) {
                        // the word of the platform for somebody: "presence" for a presence sensor, "pir" for a PIR
                        String word = null;
                        if (tb.getTasks() != null) {
                            for (Object key : tb.getTasks().keySet()) {
                                String k = String.valueOf(key);
                                if (k.equals("presence") || k.equals("pir")) {
                                    word = k;
                                }
                            }
                        }
                        if (word != null) {
                            Trigger t = new Trigger();
                            t.device = sensor;
                            t.dpId = String.valueOf(tb.getDpId());
                            t.bool = false;
                            t.value = word;
                            t.what = "somebody (" + sensor.getName() + ")";
                            out.add(t);
                        }
                    }
                }
                readSensors(sensors, index + 1, doors, out, next);
            }

            @Override
            public void onError(String errorCode, String errorMessage) {
                Log.d("powerOnScene", "no data points of " + sensor.getName() + ": " + errorMessage);
                readSensors(sensors, index + 1, doors, out, next);
            }
        });
    }

    // a scene with the same name is taken away first (the scene is made again, never twice)
    private static void removeOld(HomeBean home, String name, Runnable next, Done done) {
        ThingHomeSdk.getSceneManagerInstance().getSceneList(home.getHomeId(), new IThingResultCallback<List<SceneBean>>() {
            @Override
            public void onSuccess(List<SceneBean> scenes) {
                List<SceneBean> old = new ArrayList<>();
                for (SceneBean s : scenes) {
                    if (name.equals(s.getName())) {
                        old.add(s);
                    }
                }
                removeAll(old, 0, next, done);
            }

            @Override
            public void onError(String errorCode, String errorMessage) {
                done.finished(false, "The scenes of the home could not be read: " + errorMessage + " " + errorCode);
            }
        });
    }

    private static void removeAll(List<SceneBean> old, int index, Runnable next, Done done) {
        if (index >= old.size()) {
            next.run();
            return;
        }
        ThingHomeSdk.newSceneInstance(old.get(index).getId()).deleteScene(new IResultCallback() {
            @Override
            public void onError(String code, String error) {
                done.finished(false, "The old scene could not be removed: " + error + " " + code);
            }

            @Override
            public void onSuccess() {
                removeAll(old, index + 1, next, done);
            }
        });
    }

    private static void create(HomeBean home, String prefix, DeviceBean power, List<Trigger> triggers, Done done) {
        List<SceneCondition> conditions = new ArrayList<>();
        StringBuilder what = new StringBuilder();
        for (Trigger t : triggers) {
            SceneCondition condition;
            if (t.bool) {
                condition = SceneCondition.createDevCondition(t.device, t.dpId, BoolRule.newInstance("dp" + t.dpId, true));
            } else {
                condition = SceneCondition.createDevCondition(t.device, t.dpId, EnumRule.newInstance("dp" + t.dpId, t.value));
            }
            conditions.add(condition);
            if (what.length() > 0) {
                what.append(", ");
            }
            what.append(t.what);
        }
        // the power module: its two switches on
        HashMap<String, Object> switches = new HashMap<>();
        switches.put("1", true);
        switches.put("2", true);
        List<SceneTask> tasks = new ArrayList<>();
        tasks.add(ThingHomeSdk.getSceneManagerInstance().createDpTask(power.devId, switches));
        ThingHomeSdk.getSceneManagerInstance().createScene(home.getHomeId(), sceneName(prefix), false, DEFAULT_IMAGE, conditions, tasks, null,
                SceneBean.MATCH_TYPE_OR, new IThingResultCallback<SceneBean>() {
                    @Override
                    public void onSuccess(SceneBean scene) {
                        ThingHomeSdk.newSceneInstance(scene.getId()).enableScene(scene.getId(), new IResultCallback() {
                            @Override
                            public void onError(String code, String error) {
                                done.finished(false, "The scene was made but could not be switched on: " + error + " " + code);
                            }

                            @Override
                            public void onSuccess() {
                                Audit.report("scenario.add", sceneName(prefix), "scene_id", scene.getId(), "when", what.toString());
                                done.finished(true, "When: " + what + "\nThen the power of " + power.getName() + " is switched on.");
                            }
                        });
                    }

                    @Override
                    public void onError(String errorCode, String errorMessage) {
                        done.finished(false, "The scene could not be made: " + errorMessage + " " + errorCode);
                    }
                });
    }
}
