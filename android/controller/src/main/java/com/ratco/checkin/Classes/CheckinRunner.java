package com.ratco.checkin.Classes;

import com.ratco.checkin.Classes.CheckinPlan.Step;
import com.ratco.checkin.Classes.Devices.CheckinCurtain;
import com.thingclips.smart.sdk.api.IResultCallback;

import java.util.List;
import java.util.Timer;
import java.util.TimerTask;

/**
 * Runs the check-in mood of a room that was just booked (and of its suite when the whole suite was booked), as CheckinPlan decides.
 * It runs only in the hotels where ProjectVariables/CheckinRunner is 1. With "on first door open" in the mood it waits for the first opening of the door
 * of the room (a room without a door sensor does not wait).
 */
public final class CheckinRunner {
    private static final long STEP_GAP_MS = 3000;
    private static final long SUITE_STATUS_WAIT_MS = 4000;

    private CheckinRunner() {
    }

    private static boolean ready() {
        return PROJECT_VARIABLES.checkinRunnerEnabled && PROJECT_VARIABLES.checkInMood != null;
    }

    // the room was booked (roomStatus became 2)
    public static void onReserved(Room room) {
        if (!ready()) {
            return;
        }
        if (PROJECT_VARIABLES.checkInMood.isOnFirstDoorOpen() && room.isHasDoorSensor()) {
            EventLog.scenario("checkin", room.RoomNumber, room.RoomNumber + " check-in mood waits for the first door open");
            return;
        }
        run(room);
    }

    // the door of a booked room was opened for the first time
    public static void onFirstDoorOpen(Room room) {
        if (ready() && PROJECT_VARIABLES.checkInMood.isOnFirstDoorOpen()) {
            run(room);
        }
    }

    private static void run(Room room) {
        CheckInMood mood = PROJECT_VARIABLES.checkInMood;
        boolean saver = PROJECT_VARIABLES.isPowerSaverInstalled();
        final long afterMs = 60000L * Math.max(1, PROJECT_VARIABLES.CheckinModeTime);
        List<Step> now = CheckinPlan.now(mood.isActive(), saver, mood.isPower(), mood.isLights(), mood.isCurtain(), mood.isAc());
        List<Step> after = CheckinPlan.after(mood.isActive(), saver, mood.isPower());
        EventLog.scenario("checkin", room.RoomNumber, room.RoomNumber + " check-in mood: " + now + " then after " + (afterMs / 60000) + " min " + after);
        runSteps(room, now, 0);
        // the steps after the minutes only make sense while the room is still booked (a guest who left, or a new booking, has its own turn)
        schedule(() -> {
            if (room.roomStatus == 2) {
                runSteps(room, after, 0);
            }
        }, afterMs);
        // the whole suite was booked: the suite does the same (the member rooms each run their own)
        schedule(() -> {
            if (room.SuiteStatus == 2) {
                Suite suite = room.getMySuite();
                if (suite != null && suite.beginCheckin()) {
                    EventLog.scenario("checkin", room.RoomNumber, "suite " + suite.SuiteNumber + " check-in mood: " + now);
                    try {
                        runSuiteSteps(suite, now, 0);
                    } catch (RuntimeException e) {
                        suite.endCheckin();
                        throw e;
                    }
                    schedule(() -> {
                        try {
                            if (room.SuiteStatus == 2) {
                                runSuiteSteps(suite, after, 0);
                            }
                        } finally {
                            suite.endCheckin();
                        }
                    }, afterMs);
                }
            }
        }, SUITE_STATUS_WAIT_MS);
    }

    private static void schedule(Runnable r, long ms) {
        new Timer().schedule(new TimerTask() {
            @Override
            public void run() {
                try {
                    r.run();
                } catch (Exception e) {
                    EventLog.scenario("checkin", 0, "check-in mood failed: " + e.getMessage());
                }
            }
        }, ms);
    }

    private static void runSteps(Room room, List<Step> steps, int index) {
        if (index >= steps.size()) {
            return;
        }
        Step step = steps.get(index);
        switch (step) {
            case POWER_ON:
                if (room.isHasPower()) {
                    room.powerOnRoom(logged(room.RoomNumber, step));
                }
                break;
            case POWER_BY_CARD:
                if (room.isHasPower()) {
                    room.powerByCardRoom(logged(room.RoomNumber, step));
                }
                break;
            case POWER_OFF:
                if (room.isHasPower()) {
                    room.powerOffRoom(logged(room.RoomNumber, step));
                }
                break;
            case LIGHTS_ON:
                room.turnLightsOn();
                break;
            case CURTAINS_OPEN:
                room.openCurtain();
                break;
            case AC_ON:
                room.turnAcOn();
                break;
        }
        // one thing after the other: the power module needs a moment before the devices behind it answer
        schedule(() -> runSteps(room, steps, index + 1), STEP_GAP_MS);
    }

    // the suite has no lights step (its switches have no common meaning yet): power, curtains and the air conditioners
    private static void runSuiteSteps(Suite suite, List<Step> steps, int index) {
        if (index >= steps.size()) {
            return;
        }
        Step step = steps.get(index);
        switch (step) {
            case POWER_ON:
                if (suite.isHasPower()) {
                    suite.powerOnSuite(logged(suite.SuiteNumber, step));
                }
                break;
            case POWER_BY_CARD:
                if (suite.isHasPower()) {
                    suite.powerByCardSuite(logged(suite.SuiteNumber, step));
                }
                break;
            case POWER_OFF:
                if (suite.isHasPower()) {
                    suite.powerOffSuite(logged(suite.SuiteNumber, step));
                }
                break;
            case CURTAINS_OPEN:
                if (suite.isHasCurtain()) {
                    for (CheckinCurtain cc : suite.getCurtains()) {
                        cc.open(logged(suite.SuiteNumber, step));
                    }
                }
                break;
            case AC_ON:
                if (suite.isHasAC()) {
                    for (com.ratco.checkin.Classes.Devices.CheckinAC ac : suite.acs) {
                        ac.turnOn(logged(suite.SuiteNumber, step));
                    }
                }
                break;
            default:
                break;
        }
        schedule(() -> runSuiteSteps(suite, steps, index + 1), STEP_GAP_MS);
    }

    private static IResultCallback logged(int number, Step step) {
        return new IResultCallback() {
            @Override
            public void onError(String code, String error) {
                EventLog.scenario("checkin", number, number + " " + step + " failed: " + error);
            }

            @Override
            public void onSuccess() {
                EventLog.scenario("checkin", number, number + " " + step + " done");
            }
        };
    }
}
