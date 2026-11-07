package com.ratco.checkin.Classes;

import android.os.Handler;
import android.os.Looper;
import android.util.Log;

import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.scene.dev.TaskListBean;
import com.thingclips.smart.home.sdk.callback.IThingResultCallback;
import com.thingclips.smart.sdk.api.IDevListener;
import com.thingclips.smart.sdk.api.IThingDevice;
import com.thingclips.smart.sdk.bean.DeviceBean;

import org.json.JSONObject;

import java.util.ArrayList;
import java.util.Iterator;
import java.util.List;
import java.util.Map;
import java.util.TreeMap;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.CopyOnWriteArrayList;

/**
 * What the devices of the rooms are doing, for the installer: the last state of every data point of a device (shown on its card) and the log of
 * every change since the session began (the log of the events: the way to follow what a scenario did). Both live in the memory only and are emptied
 * when the session ends (log out, the server refuses the token, another hotel is chosen).
 */
public class DeviceEvents {
    private static final int MAX_EVENTS = 3000;
    private static Handler main;

    // made when it is first needed (the tests of the words run without Android)
    private static synchronized Handler main() {
        if (main == null) {
            main = new Handler(Looper.getMainLooper());
        }
        return main;
    }

    /** a change that was seen on a device */
    public static class Event {
        public final long time;
        public final String device;
        public final String text;

        Event(long time, String device, String text) {
            this.time = time;
            this.device = device;
            this.text = text;
        }
    }

    public interface Listener {
        void changed();
    }

    /** what is known about one data point of a device */
    private static class Point {
        String name;
        String code = "";
        String type = "";
        Map<String, String> labels = new ConcurrentHashMap<>();
        int scale = 0;
        String unit = "";
    }

    private static final List<Event> EVENTS = new ArrayList<>();
    private static final Map<String, Map<Integer, Point>> POINTS = new ConcurrentHashMap<>();
    private static final Map<String, TreeMap<Integer, String>> STATE = new ConcurrentHashMap<>();
    private static final Map<String, IThingDevice> WATCHED = new ConcurrentHashMap<>();
    private static final Map<String, IDevListener> LISTENERS = new ConcurrentHashMap<>();
    private static final Map<String, Boolean> ONLINE = new ConcurrentHashMap<>();
    private static final List<Listener> SCREENS = new CopyOnWriteArrayList<>();
    private static final Map<String, List<Listener>> CARDS = new ConcurrentHashMap<>();

    // ---- what a value is called

    /** the words of a value of a data point, by the code of the data point (the words of the cloud when the code is not known here) */
    static String friendly(String code, String name, String raw, String cloudLabel) {
        String c = code == null ? "" : code;
        if (c.equals("pir")) {
            return "Motion: " + ("pir".equals(raw) ? "somebody" : "nobody");
        }
        if (c.equals("doorcontact_state")) {
            return "Door: " + ("true".equals(raw) ? "open" : "close");
        }
        if (c.matches("switch_\\d+")) {
            return "L" + c.substring(7) + ": " + ("true".equals(raw) ? "on" : "off");
        }
        if (c.equals("switch") || c.equals("switch_led")) {
            return "Switch: " + ("true".equals(raw) ? "on" : "off");
        }
        String label = name == null || name.isEmpty() ? (c.isEmpty() ? "dp" : c) : name;
        return label + ": " + (cloudLabel != null && !cloudLabel.isEmpty() ? cloudLabel : raw);
    }

    private static String format(String devId, int dpId, Object value) {
        Map<Integer, Point> points = POINTS.get(devId);
        Point p = points == null ? null : points.get(dpId);
        String raw = String.valueOf(value);
        if (p == null) {
            return friendly("", "dp" + dpId, raw, null);
        }
        String cloud = p.labels.get(raw);
        if (cloud == null && "value".equals(p.type)) {
            try {
                double v = Double.parseDouble(raw) / Math.pow(10, p.scale);
                cloud = (v == Math.floor(v) ? String.valueOf((long) v) : String.valueOf(v)) + (p.unit == null ? "" : " " + p.unit);
            } catch (NumberFormatException e) {
                cloud = null;
            }
        }
        return friendly(p.code, p.name, raw, cloud == null ? null : cloud.toLowerCase());
    }

    // ---- watching the devices

    /** the device is followed from now on (once): its changes go to the log and to its card */
    public static synchronized void watch(DeviceBean device) {
        if (device == null || device.getDevId() == null || WATCHED.containsKey(device.getDevId())) {
            return;
        }
        final String devId = device.getDevId();
        ONLINE.put(devId, device.getIsOnline());
        // what the data points are called comes from the cloud, then the present values are shown
        ThingHomeSdk.getSceneManagerInstance().getDeviceConditionOperationList(devId, new IThingResultCallback<List<TaskListBean>>() {
            @Override
            public void onSuccess(List<TaskListBean> result) {
                Map<Integer, Point> points = new ConcurrentHashMap<>();
                for (TaskListBean tb : result) {
                    Point p = new Point();
                    p.name = tb.getName();
                    p.type = tb.getType();
                    try {
                        p.code = tb.getSchemaBean() == null || tb.getSchemaBean().code == null ? "" : tb.getSchemaBean().code;
                    } catch (Exception e) {
                        p.code = "";
                    }
                    if (tb.getTasks() != null) {
                        for (Map.Entry<Object, String> entry : tb.getTasks().entrySet()) {
                            p.labels.put(String.valueOf(entry.getKey()), String.valueOf(entry.getValue()));
                        }
                    }
                    if (tb.getValueSchemaBean() != null) {
                        p.scale = tb.getValueSchemaBean().scale;
                        p.unit = tb.getValueSchemaBean().unit;
                    }
                    points.put((int) tb.getDpId(), p);
                }
                POINTS.put(devId, points);
                loadPresentValues(device);
            }

            @Override
            public void onError(String errorCode, String errorMessage) {
                Log.d("deviceEvents", "no names of the data points of " + device.getName() + ": " + errorMessage);
                loadPresentValues(device);
            }
        });
        IThingDevice thing = ThingHomeSdk.newDeviceInstance(devId);
        IDevListener listener = new IDevListener() {
            @Override
            public void onDpUpdate(String id, String dpStr) {
                changeSeen(device, dpStr);
            }

            @Override
            public void onRemoved(String id) {
                add(device.getName(), "removed");
            }

            @Override
            public void onStatusChanged(String id, boolean online) {
                ONLINE.put(devId, online);
                add(device.getName(), online ? "online" : "offline");
                notifyCards(devId);
            }

            @Override
            public void onNetworkStatusChanged(String id, boolean status) {
            }

            @Override
            public void onDevInfoUpdate(String id) {
            }
        };
        thing.registerDevListener(listener);
        WATCHED.put(devId, thing);
        LISTENERS.put(devId, listener);
    }

    private static void loadPresentValues(DeviceBean device) {
        TreeMap<Integer, String> state = new TreeMap<>();
        Map<String, Object> dps = device.getDps();
        if (dps != null) {
            for (Map.Entry<String, Object> entry : dps.entrySet()) {
                try {
                    int dpId = Integer.parseInt(entry.getKey());
                    if (isShown(device.getDevId(), dpId)) {
                        state.put(dpId, format(device.getDevId(), dpId, entry.getValue()));
                    }
                } catch (NumberFormatException e) {
                    // not a data point of the device
                }
            }
        }
        STATE.put(device.getDevId(), state);
        main().post(() -> notifyCards(device.getDevId()));
    }

    /** the data points the cloud lists as reporting ones are shown; when its list is empty everything is shown */
    private static boolean isShown(String devId, int dpId) {
        Map<Integer, Point> points = POINTS.get(devId);
        return points == null || points.isEmpty() || points.containsKey(dpId);
    }

    private static void changeSeen(DeviceBean device, String dpStr) {
        final String devId = device.getDevId();
        try {
            JSONObject changes = new JSONObject(dpStr);
            TreeMap<Integer, String> state = STATE.get(devId);
            if (state == null) {
                state = new TreeMap<>();
                STATE.put(devId, state);
            }
            Iterator<String> keys = changes.keys();
            while (keys.hasNext()) {
                String key = keys.next();
                int dpId = Integer.parseInt(key);
                String now = format(devId, dpId, changes.get(key));
                String before = state.get(dpId);
                state.put(dpId, now);
                add(device.getName(), before == null || before.equals(now) ? now : before + "  >  " + now.substring(now.indexOf(": ") + 2));
            }
        } catch (Exception e) {
            add(device.getName(), String.valueOf(dpStr));
        }
        main().post(() -> notifyCards(devId));
    }

    // ---- the card of a device

    /** the last state of every data point of the device, one line each */
    public static String summary(String devId) {
        TreeMap<Integer, String> state = STATE.get(devId);
        if (state == null || state.isEmpty()) {
            return "";
        }
        StringBuilder sb = new StringBuilder();
        for (String line : state.values()) {
            if (sb.length() > 0) {
                sb.append('\n');
            }
            sb.append(line);
        }
        return sb.toString();
    }

    public static boolean isOnline(String devId, boolean fallback) {
        Boolean online = ONLINE.get(devId);
        return online == null ? fallback : online;
    }

    public static void subscribeCard(String devId, Listener listener) {
        CARDS.computeIfAbsent(devId, k -> new CopyOnWriteArrayList<>()).add(listener);
    }

    public static void unsubscribeCard(String devId, Listener listener) {
        List<Listener> list = CARDS.get(devId);
        if (list != null) {
            list.remove(listener);
        }
    }

    private static void notifyCards(String devId) {
        List<Listener> list = CARDS.get(devId);
        if (list != null) {
            for (Listener l : list) {
                l.changed();
            }
        }
    }

    // ---- the log of the session

    static void add(String device, String text) {
        synchronized (EVENTS) {
            EVENTS.add(new Event(System.currentTimeMillis(), device, text));
            while (EVENTS.size() > MAX_EVENTS) {
                EVENTS.remove(0);
            }
        }
        main().post(() -> {
            for (Listener l : SCREENS) {
                l.changed();
            }
        });
    }

    /** the events, the newest first, of the devices whose name starts with the filter (all when it is empty) and contains the words */
    public static List<Event> events(String prefix, String words) {
        List<Event> out = new ArrayList<>();
        String w = words == null ? "" : words.trim().toLowerCase();
        synchronized (EVENTS) {
            for (int i = EVENTS.size() - 1; i >= 0; i--) {
                Event e = EVENTS.get(i);
                if (prefix != null && !prefix.isEmpty() && (e.device == null || !e.device.startsWith(prefix))) {
                    continue;
                }
                if (!w.isEmpty() && !((e.device + " " + e.text).toLowerCase().contains(w))) {
                    continue;
                }
                out.add(e);
            }
        }
        return out;
    }

    public static int count() {
        synchronized (EVENTS) {
            return EVENTS.size();
        }
    }

    public static void subscribeScreen(Listener l) {
        SCREENS.add(l);
    }

    public static void unsubscribeScreen(Listener l) {
        SCREENS.remove(l);
    }

    /** empties the log (the button of the screen of the log) */
    public static void clearLog() {
        synchronized (EVENTS) {
            EVENTS.clear();
        }
        main().post(() -> {
            for (Listener l : SCREENS) {
                l.changed();
            }
        });
    }

    /** the session ends: the log, the states and the listeners of the devices go */
    public static synchronized void endSession() {
        for (Map.Entry<String, IThingDevice> entry : WATCHED.entrySet()) {
            try {
                entry.getValue().unRegisterDevListener();
            } catch (Exception e) {
                Log.d("deviceEvents", "listener not removed: " + e.getMessage());
            }
        }
        WATCHED.clear();
        LISTENERS.clear();
        POINTS.clear();
        STATE.clear();
        ONLINE.clear();
        clearLog();
    }
}
