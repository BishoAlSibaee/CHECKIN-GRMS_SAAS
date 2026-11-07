package com.ratco.checkin.Classes;

import java.util.ArrayList;
import java.util.List;

/**
 * What the check-in mood does, as a list of steps (no devices here: the decision only, so it can be tested with numbers).
 *
 * Mood not active: a room with a power saver (the card reader) is put on "power by card"; a room without one is left alone.
 * Mood active: the power is turned on first (when the mood says so), then the things of the mood (lights, curtains, air conditioner); when the minutes of the
 * mood are over the room goes back to "power by card" (power saver) or to "power off" and the power scenario takes over (no power saver).
 */
public final class CheckinPlan {
    public enum Step { POWER_ON, LIGHTS_ON, CURTAINS_OPEN, AC_ON, POWER_BY_CARD, POWER_OFF }

    private CheckinPlan() {
    }

    // the steps to do at once
    public static List<Step> now(boolean moodActive, boolean powerSaver, boolean power, boolean lights, boolean curtain, boolean ac) {
        List<Step> steps = new ArrayList<>();
        if (!moodActive) {
            if (powerSaver) {
                steps.add(Step.POWER_BY_CARD);
            }
            return steps;
        }
        if (power) {
            steps.add(Step.POWER_ON);
        }
        if (lights) {
            steps.add(Step.LIGHTS_ON);
        }
        if (curtain) {
            steps.add(Step.CURTAINS_OPEN);
        }
        if (ac) {
            steps.add(Step.AC_ON);
        }
        return steps;
    }

    // the steps when the minutes of the mood are over (nothing when the mood did not turn the power on)
    public static List<Step> after(boolean moodActive, boolean powerSaver, boolean power) {
        List<Step> steps = new ArrayList<>();
        if (moodActive && power) {
            steps.add(powerSaver ? Step.POWER_BY_CARD : Step.POWER_OFF);
        }
        return steps;
    }
}
