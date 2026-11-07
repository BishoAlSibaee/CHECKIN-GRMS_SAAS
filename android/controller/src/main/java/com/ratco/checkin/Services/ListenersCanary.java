package com.ratco.checkin.Services;

import android.content.Context;
import android.content.SharedPreferences;
import android.os.Handler;
import android.os.Looper;

import com.ratco.checkin.Classes.Devices.CheckinServiceSwitch;
import com.ratco.checkin.Classes.EventLog;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Classes.Tuya;
import com.ratco.checkin.MyApp;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.sdk.api.IResultCallback;

import org.json.JSONObject;

import java.util.ArrayList;
import java.util.Collections;
import java.util.List;

/**
 * The test of the way the events come: every few minutes the DND button of a room that nobody uses is turned on, and off five seconds later. When the devices
 * answer with the event of the button, the whole way (the cloud, the devices, the listeners of this app) works. The event of the test is taken here and does not go
 * on as a DND of a guest. Two failures in two different rooms, one after the other, mean that the events do not come: the cures of the watcher start at once.
 */
public final class ListenersCanary {

    public interface Failure {
        void onEventsNotComing(String reason);
    }

    private static final long EVERY_MS = 4 * 60 * 1000L;
    private static final long OFF_AFTER_MS = 5 * 1000L;
    private static final long WAIT_ECHO_MS = 12 * 1000L;

    private static ListenersCanary running;

    private final Context context;
    private final ServerService service;
    private final Failure failure;
    private final Handler handler = new Handler(Looper.getMainLooper());
    private final SharedPreferences prefs;

    private boolean started = false;
    private int failures = 0;
    private int failedRoom = 0;
    private long lastOkAt = 0;

    // the test that is going on
    private String testDevice = null;
    private long testDp = 0;
    private int testRoom = 0;
    private long sentAt = 0;
    private boolean echoOn = false;
    private long echoMs = 0;
    private long ignoreUntil = 0;

    public ListenersCanary(ServerService service, Failure failure) {
        this.service = service;
        this.context = service.getApplicationContext();
        this.failure = failure;
        this.prefs = context.getSharedPreferences("canary", Context.MODE_PRIVATE);
        running = this;
    }

    public void start() {
        if (started) {
            return;
        }
        started = true;
        recover();
        handler.postDelayed(this::tick, 2 * 60 * 1000L);
    }

    public void stop() {
        started = false;
        handler.removeCallbacksAndMessages(null);
        if (running == this) {
            running = null;
        }
    }

    // called by the service switch for every event of its data points: true when it belongs to the test (it is not a button pressed by somebody)
    public static boolean consume(String deviceId, String dpStr, long dnd) {
        ListenersCanary c = running;
        if (c == null || c.testDevice == null || !c.testDevice.equals(deviceId) || dnd < 0) {
            return false;
        }
        if (System.currentTimeMillis() > c.ignoreUntil) {
            return false;
        }
        try {
            JSONObject msg = new JSONObject(dpStr);
            if (!msg.has(String.valueOf(dnd))) {
                return false;
            }
            if (msg.getBoolean(String.valueOf(dnd)) && !c.echoOn) {
                c.echoOn = true;
                c.echoMs = System.currentTimeMillis() - c.sentAt;
            }
            return true;
        } catch (Exception e) {
            return false;
        }
    }

    // a test that did not finish (the app was stopped between the on and the off) leaves the button on: it is turned off
    private void recover() {
        String left = prefs.getString("open", "");
        if (left.isEmpty()) {
            return;
        }
        try {
            String[] p = left.split("\\|");
            EventLog.scenario("canary", Integer.parseInt(p[2]), Integer.parseInt(p[2]) + " an unfinished test is closed: DND off");
            ThingHomeSdk.newDeviceInstance(p[0]).publishDps("{\"" + p[1] + "\": false}", new IResultCallback() {
                @Override
                public void onError(String code, String error) {
                }

                @Override
                public void onSuccess() {
                }
            });
        } catch (Exception ignored) {
        }
        prefs.edit().remove("open").apply();
    }

    private boolean usable(Room r) {
        CheckinServiceSwitch sw = r.getMainServiceSwitch();
        return r.roomStatus == 1 && r.ClientIn == 0 && (!r.isHasDoorSensor() || r.doorStatus == 0)
                && sw != null && sw.dnd != null && !sw.dnd.getCurrent() && sw.device.getIsOnline();
    }

    // the reception asks for a test now
    public String runNow() {
        if (!service.isBooted()) {
            return "the devices are not connected yet";
        }
        if (testDevice != null) {
            return "a test is running";
        }
        handler.post(() -> test(true));
        return "test started: see the scenario canary in the events";
    }

    private void tick() {
        if (!started) {
            return;
        }
        handler.postDelayed(this::tick, EVERY_MS);
        test(false);
    }

    private void test(boolean forced) {
        try {
            if (!service.isBooted() || testDevice != null || MyApp.ROOMS == null) {
                return;
            }
            // a real event came in the last minutes (after the last good test): the way works, nothing to test
            long now = System.currentTimeMillis();
            if (!forced && Tuya.LastListenersActionTime > lastOkAt + 1000 && now - Tuya.LastListenersActionTime < EVERY_MS) {
                return;
            }
            List<Room> rooms = new ArrayList<>(MyApp.ROOMS);
            Collections.shuffle(rooms);
            Room chosen = null;
            for (Room r : rooms) {
                // after a failure the next room must be another one (a broken device must not look like broken events)
                if (usable(r) && r.RoomNumber != failedRoom) {
                    chosen = r;
                    break;
                }
            }
            if (chosen == null) {
                EventLog.scenario("canary", 0, "Test skipped: no empty room with a working service switch");
                return;
            }
            run(chosen);
        } catch (Exception e) {
            EventLog.scenario("canary", 0, "Test failed to start: " + e.getMessage());
        }
    }

    private void run(Room room) {
        final CheckinServiceSwitch sw = room.getMainServiceSwitch();
        testDevice = sw.device.devId;
        testDp = sw.dnd.dpId;
        testRoom = room.RoomNumber;
        echoOn = false;
        echoMs = 0;
        sentAt = System.currentTimeMillis();
        ignoreUntil = sentAt + OFF_AFTER_MS + WAIT_ECHO_MS + 5000;
        prefs.edit().putString("open", testDevice + "|" + testDp + "|" + testRoom).apply();
        sw.dnd.setCurrent(true);
        sw.canaryDnd(true, new IResultCallback() {
            @Override
            public void onError(String code, String error) {
                // the cloud refused the command: the account or the cloud, not the events
                EventLog.scenario("canary", testRoom, testRoom + " test failed: the command was refused (" + error + ")");
            }

            @Override
            public void onSuccess() {
                EventLog.scenario("canary", testRoom, testRoom + " test: DND on sent to " + sw.device.name);
            }
        });
        handler.postDelayed(() -> off(sw), OFF_AFTER_MS);
        handler.postDelayed(this::finish, OFF_AFTER_MS + WAIT_ECHO_MS);
    }

    private void off(CheckinServiceSwitch sw) {
        sw.canaryDnd(false, new IResultCallback() {
            @Override
            public void onError(String code, String error) {
                EventLog.scenario("canary", testRoom, testRoom + " test: DND off failed, it is sent again (" + error + ")");
                handler.postDelayed(() -> sw.canaryDnd(false, new IResultCallback() {
                    @Override
                    public void onError(String c, String e) {
                        EventLog.scenario("canary", testRoom, testRoom + " test failed: DND stayed on, check the room");
                    }

                    @Override
                    public void onSuccess() {
                        prefs.edit().remove("open").apply();
                    }
                }), 3000);
            }

            @Override
            public void onSuccess() {
                prefs.edit().remove("open").apply();
            }
        });
        sw.dnd.setCurrent(false);
    }

    private void finish() {
        int room = testRoom;
        boolean ok = echoOn;
        long ms = echoMs;
        testDevice = null;
        if (ok) {
            failures = 0;
            failedRoom = 0;
            lastOkAt = System.currentTimeMillis();
            com.ratco.checkin.Classes.Health.canaryOkAt = lastOkAt;
            com.ratco.checkin.Classes.Health.canaryMs = ms;
            Tuya.LastListenersActionTime = lastOkAt;
            EventLog.scenario("canary", room, room + " test done: the event came back in " + ms + " ms");
            return;
        }
        failures++;
        com.ratco.checkin.Classes.Health.canaryFailedAt = System.currentTimeMillis();
        EventLog.scenario("canary", room, room + " test failed: no event came back in " + (WAIT_ECHO_MS / 1000) + " s (failure " + failures + ")");
        failedRoom = room;
        if (failures >= 2) {
            failures = 0;
            failure.onEventsNotComing("two tests in a row got no event back");
        }
    }
}
