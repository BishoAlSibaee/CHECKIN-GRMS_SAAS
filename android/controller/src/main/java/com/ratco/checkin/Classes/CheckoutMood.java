package com.ratco.checkin.Classes;

import com.thingclips.smart.sdk.api.IResultCallback;

import org.json.JSONException;
import org.json.JSONObject;

import java.util.HashMap;
import java.util.Map;
import java.util.Timer;
import java.util.TimerTask;

/**
 * What happens in a room when the guest checks out (the room goes from occupied to "needs preparation"):
 *  - the mood is not active (ProjectVariables/CheckoutModeActive is 0): the power goes at once; "Poweroff after checkout" (PoweroffAfterHK) 0 = power off,
 *    1 = power by card;
 *  - the mood is active: the lights are switched off, the curtains closed and the air conditioners switched off at once (what the mood has ticked), and when
 *    CheckoutModeTime minutes are over the power goes off, as the last step (when "Turn Power Off" is ticked).
 * A room that was booked again while the minutes ran keeps its power.
 */
public class CheckoutMood {

    boolean power ;
    boolean lights ;
    boolean ac ;
    boolean curtain ;

    int active;

    // the power-off of each room that waits for its minutes (a new checkout of the same room replaces it)
    private static final Map<Integer, Timer> waiting = new HashMap<>();

    public CheckoutMood(String actions,int active) {
        this.active = active;
        if (actions != null) {
            try {
                JSONObject res = new JSONObject(actions);
                power = res.getBoolean("power");
                lights = res.getBoolean("lights");
                ac = res.getBoolean("ac");
                curtain = res.getBoolean("curtain");
            } catch (JSONException e) {
                e.printStackTrace();
            }
        }
    }

    public boolean isActive() {
        return active > 0;
    }

    public boolean isLights() {
        return lights;
    }

    public boolean isAc() {
        return ac;
    }

    public boolean isCurtain() {
        return curtain;
    }

    public boolean isPower() {
        return power;
    }

    // the guest of the room checked out
    public static void start(Room room) {
        CheckoutMood mood = PROJECT_VARIABLES.checkoutMood;
        cancel(room);
        startSuite(room);
        if (mood == null || !mood.isActive()) {
            powerAtOnce(room);
            return;
        }
        EventLog.scenario("checkout", room.RoomNumber, room.RoomNumber + " checkout mood: lights " + mood.isLights() + ", curtains " + mood.isCurtain() + ", ac " + mood.isAc()
                + ", power off after " + PROJECT_VARIABLES.CheckoutModeTime + " min " + mood.isPower());
        if (mood.isLights()) {
            room.turnLightsOff();
        }
        if (mood.isCurtain()) {
            room.closeCurtain();
        }
        if (mood.isAc()) {
            room.turnAcOff();
        }
        if (!mood.isPower()) {
            return;
        }
        Timer timer = new Timer();
        synchronized (waiting) {
            waiting.put(room.RoomNumber, timer);
        }
        timer.schedule(new TimerTask() {
            @Override
            public void run() {
                synchronized (waiting) {
                    waiting.remove(room.RoomNumber);
                }
                try {
                    // a guest who was booked in the meantime has his own turn
                    if (room.roomStatus == 2) {
                        EventLog.scenario("checkout", room.RoomNumber, room.RoomNumber + " checkout mood: the room was booked again, power stays");
                    } else if (room.isHasPower()) {
                        room.powerOffRoom(logged(room, "power off after the minutes"));
                    }
                } catch (Exception e) {
                    EventLog.scenario("checkout", room.RoomNumber, room.RoomNumber + " checkout mood failed: " + e.getMessage());
                }
            }
        }, 60000L * Math.max(1, PROJECT_VARIABLES.CheckoutModeTime));
    }

    // a room that is booked again does not wait for the power-off of the guest before
    public static void cancel(Room room) {
        Timer timer;
        synchronized (waiting) {
            timer = waiting.remove(room.RoomNumber);
        }
        if (timer != null) {
            timer.cancel();
        }
        cancelSuite(room);
    }

    // ---- the suite of the room: its own devices do the same, once, when none of its rooms is booked any more ----

    private static final long SUITE_STATUS_WAIT_MS = 4000;
    // the suites that are in the middle of their check-out (one run for the suite, not one for each of its rooms)
    private static final Map<Integer, Timer> suites = new HashMap<>();

    private static void startSuite(Room room) {
        Suite suite = room.SuiteId > 0 ? room.getMySuite() : null;
        if (suite == null) {
            return;
        }
        Timer timer = new Timer();
        synchronized (suites) {
            if (suites.containsKey(suite.id)) {
                return;
            }
            suites.put(suite.id, timer);
        }
        timer.schedule(new TimerTask() {
            @Override
            public void run() {
                try {
                    suiteNow(suite, room);
                } catch (Exception e) {
                    release(suite);
                    EventLog.scenario("checkout", room.RoomNumber, "suite " + suite.SuiteNumber + " checkout mood failed: " + e.getMessage());
                }
            }
        }, SUITE_STATUS_WAIT_MS);
    }

    private static void suiteNow(Suite suite, Room room) {
        // a room of the suite that is booked keeps the devices of the suite as they are
        for (Room r : suite.RoomsList) {
            if (r.roomStatus == 2) {
                release(suite);
                return;
            }
        }
        CheckoutMood mood = PROJECT_VARIABLES.checkoutMood;
        if (mood == null || !mood.isActive()) {
            if (suite.isHasPower()) {
                if (PROJECT_VARIABLES.getIsPowerOffAfterCheckout()) {
                    suite.powerOffSuite(suiteLogged(suite, "power off"));
                } else {
                    suite.powerByCardSuite(suiteLogged(suite, "power by card"));
                }
            }
            release(suite);
            return;
        }
        EventLog.scenario("checkout", room.RoomNumber, "suite " + suite.SuiteNumber + " checkout mood: lights " + mood.isLights() + ", curtains " + mood.isCurtain()
                + ", ac " + mood.isAc() + ", power off after " + PROJECT_VARIABLES.CheckoutModeTime + " min " + mood.isPower());
        if (mood.isLights()) {
            suite.turnLightsOff();
        }
        if (mood.isCurtain()) {
            suite.closeCurtain();
        }
        if (mood.isAc()) {
            suite.turnAcOff();
        }
        if (!mood.isPower() || !suite.isHasPower()) {
            release(suite);
            return;
        }
        Timer timer = new Timer();
        synchronized (suites) {
            suites.put(suite.id, timer);
        }
        timer.schedule(new TimerTask() {
            @Override
            public void run() {
                try {
                    release(suite);
                    boolean booked = false;
                    for (Room r : suite.RoomsList) {
                        booked = booked || r.roomStatus == 2;
                    }
                    if (booked) {
                        EventLog.scenario("checkout", room.RoomNumber, "suite " + suite.SuiteNumber + " checkout mood: booked again, power stays");
                    } else {
                        suite.powerOffSuite(suiteLogged(suite, "power off after the minutes"));
                    }
                } catch (Exception e) {
                    EventLog.scenario("checkout", room.RoomNumber, "suite " + suite.SuiteNumber + " checkout mood failed: " + e.getMessage());
                }
            }
        }, 60000L * Math.max(1, PROJECT_VARIABLES.CheckoutModeTime));
    }

    private static void release(Suite suite) {
        synchronized (suites) {
            suites.remove(suite.id);
        }
    }

    private static void cancelSuite(Room room) {
        Suite suite = room.SuiteId > 0 ? room.getMySuite() : null;
        if (suite == null) {
            return;
        }
        Timer timer;
        synchronized (suites) {
            timer = suites.remove(suite.id);
        }
        if (timer != null) {
            timer.cancel();
        }
    }

    private static IResultCallback suiteLogged(Suite suite, String what) {
        return new IResultCallback() {
            @Override
            public void onError(String code, String error) {
                EventLog.scenario("checkout", suite.SuiteNumber, "suite " + suite.SuiteNumber + " checkout " + what + " failed: " + code + " " + error);
            }

            @Override
            public void onSuccess() {
                EventLog.scenario("checkout", suite.SuiteNumber, "suite " + suite.SuiteNumber + " checkout " + what + " sent");
            }
        };
    }

    private static void powerAtOnce(Room room) {
        if (!room.isHasPower()) {
            return;
        }
        if (PROJECT_VARIABLES.getIsPowerOffAfterCheckout()) {
            room.powerOffRoom(logged(room, "power off"));
        } else {
            room.powerByCardRoom(logged(room, "power by card"));
        }
    }

    private static IResultCallback logged(Room room, String what) {
        return new IResultCallback() {
            @Override
            public void onError(String code, String error) {
                EventLog.scenario("checkout", room.RoomNumber, room.RoomNumber + " checkout " + what + " failed: " + code + " " + error);
            }

            @Override
            public void onSuccess() {
                EventLog.scenario("checkout", room.RoomNumber, room.RoomNumber + " checkout " + what + " sent");
            }
        };
    }
}
