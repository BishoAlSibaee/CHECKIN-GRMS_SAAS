package com.ratco.checkin.Classes;

import static org.junit.Assert.assertEquals;
import static org.junit.Assert.assertFalse;
import static org.junit.Assert.assertTrue;

import java.util.Arrays;
import java.util.Collections;
import java.util.List;

import org.junit.Test;

public class DeviceNamesTest {
    @Test
    public void theNamesKeepTheOldOnesForTheFirstDevice() {
        assertEquals("101AC", DeviceNames.fullName("101", "AC", 1));
        assertEquals("101AC2", DeviceNames.fullName("101", "AC", 2));
        assertEquals("101Switch1", DeviceNames.fullName("101", "Switch", 1));
        assertEquals("101MotionSensor5", DeviceNames.fullName("101", "MotionSensor", 5));
        assertEquals("101ServiceSwitch", DeviceNames.fullName("101", "ServiceSwitch", 1));
        assertEquals("101ServiceSwitch2", DeviceNames.fullName("101", "ServiceSwitch", 2));
        assertEquals("Suite450Switch20", DeviceNames.fullName("Suite450", "Switch", 20));
        assertEquals("101Power", DeviceNames.fullName("101", "Power", 1));
        assertEquals("101ZGatway", DeviceNames.fullName("101", "ZGatway", 1));
    }

    @Test
    public void numbersOfDevicesAlreadyInTheRoomAreNotOffered() {
        List<String> taken = Arrays.asList("101Switch1", "101Switch3", "101AC");
        List<Integer> free = DeviceNames.freeNumbers("101", "Switch", taken);
        assertFalse(free.contains(1));
        assertTrue(free.contains(2));
        assertFalse(free.contains(3));
        assertEquals(18, free.size());
        assertEquals(Integer.valueOf(2), DeviceNames.freeNumbers("101", "AC", taken).get(0));
        assertEquals(20, DeviceNames.freeNumbers("102", "Switch", taken).size());
    }

    @Test
    public void aKindWithAllItsNumbersTakenAndTheSingleKindsAreHidden() {
        java.util.ArrayList<String> taken = new java.util.ArrayList<>();
        for (int n = 1; n <= 20; n++) {
            taken.add(DeviceNames.fullName("101", "Shutter", n));
        }
        taken.add("101Power");
        List<String> types = DeviceNames.availableTypes("101", taken);
        assertFalse(types.contains("Shutter"));
        assertFalse(types.contains("Power"));
        assertTrue(types.contains("ZGatway"));
        assertTrue(types.contains("Switch"));
        assertEquals(DeviceNames.TYPES.size(), DeviceNames.availableTypes("101", Collections.<String>emptyList()).size());
    }
}
