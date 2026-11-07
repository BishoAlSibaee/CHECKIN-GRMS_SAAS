package com.ratco.checkin.Classes;

import static org.junit.Assert.assertEquals;

import com.ratco.checkin.Classes.CheckinPlan.Step;

import org.junit.Test;

import java.util.Arrays;
import java.util.Collections;

public class CheckinPlanTest {
    @Test
    public void inactiveMoodWithPowerSaverPutsThePowerOnCard() {
        assertEquals(Collections.singletonList(Step.POWER_BY_CARD), CheckinPlan.now(false, true, true, true, true, true));
        assertEquals(Collections.emptyList(), CheckinPlan.after(false, true, true));
    }

    @Test
    public void inactiveMoodWithoutPowerSaverDoesNothing() {
        assertEquals(Collections.emptyList(), CheckinPlan.now(false, false, true, true, true, true));
        assertEquals(Collections.emptyList(), CheckinPlan.after(false, false, true));
    }

    @Test
    public void activeMoodTurnsThePowerOnFirstThenTheThingsOfTheMood() {
        assertEquals(Arrays.asList(Step.POWER_ON, Step.LIGHTS_ON, Step.CURTAINS_OPEN, Step.AC_ON), CheckinPlan.now(true, true, true, true, true, true));
        assertEquals(Arrays.asList(Step.POWER_ON, Step.AC_ON), CheckinPlan.now(true, false, true, false, false, true));
    }

    @Test
    public void afterTheMinutesTheRoomGoesBackToTheCardOrToPowerOff() {
        assertEquals(Collections.singletonList(Step.POWER_BY_CARD), CheckinPlan.after(true, true, true));
        assertEquals(Collections.singletonList(Step.POWER_OFF), CheckinPlan.after(true, false, true));
    }

    @Test
    public void aMoodThatDoesNotTurnThePowerOnLeavesThePowerAlone() {
        assertEquals(Arrays.asList(Step.LIGHTS_ON), CheckinPlan.now(true, true, false, true, false, false));
        assertEquals(Collections.emptyList(), CheckinPlan.after(true, true, false));
    }
}
