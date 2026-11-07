package com.ratco.checkin.Classes;

import static org.junit.Assert.assertFalse;
import static org.junit.Assert.assertTrue;

import org.junit.Test;

public class DeviceNameMatchTest {
    @Test
    public void theFirstAndTheNumberedDevicesOfAKindMatch() {
        assertTrue(DeviceNameMatch.matches("101AC", "101", "AC"));
        assertTrue(DeviceNameMatch.matches("101AC2", "101", "AC"));
        assertTrue(DeviceNameMatch.matches("101AC20", "101", "AC"));
        assertTrue(DeviceNameMatch.matches("101Switch16", "101", "Switch"));
        assertTrue(DeviceNameMatch.matches("Suite450Switch3", "Suite450", "Switch"));
        assertTrue(DeviceNameMatch.matches("101ServiceSwitch2", "101", "ServiceSwitch"));
    }

    @Test
    public void otherRoomsKindsAndWrongNumbersDoNotMatch() {
        assertFalse(DeviceNameMatch.matches("1011AC", "101", "AC"));
        assertFalse(DeviceNameMatch.matches("101ACx", "101", "AC"));
        assertFalse(DeviceNameMatch.matches("101AC21", "101", "AC"));
        assertFalse(DeviceNameMatch.matches("101AC0", "101", "AC"));
        assertFalse(DeviceNameMatch.matches("101AC02", "101", "AC"));
        assertFalse(DeviceNameMatch.matches("10Switch1", "101", "Switch"));
        assertFalse(DeviceNameMatch.matches("101ServiceSwitch", "101", "Switch"));
        assertFalse(DeviceNameMatch.matches(null, "101", "AC"));
    }
}
