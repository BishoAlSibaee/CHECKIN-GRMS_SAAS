package com.ratco.checkin.Classes;

import static org.junit.Assert.assertEquals;

import org.junit.Test;

public class DeviceEventsTest {
    @Test
    public void theWordsOfTheStatesOfTheDevices() {
        assertEquals("Motion: somebody", DeviceEvents.friendly("pir", "PIR", "pir", null));
        assertEquals("Motion: nobody", DeviceEvents.friendly("pir", "PIR", "none", null));
        assertEquals("Door: open", DeviceEvents.friendly("doorcontact_state", "Door", "true", null));
        assertEquals("Door: close", DeviceEvents.friendly("doorcontact_state", "Door", "false", null));
        assertEquals("L1: on", DeviceEvents.friendly("switch_1", "Switch 1", "true", null));
        assertEquals("L2: off", DeviceEvents.friendly("switch_2", "Switch 2", "false", null));
        assertEquals("Temperature: 24 c", DeviceEvents.friendly("temp_current", "Temperature", "240", "24 c"));
        assertEquals("dp9: 7", DeviceEvents.friendly("", "dp9", "7", null));
    }
}
