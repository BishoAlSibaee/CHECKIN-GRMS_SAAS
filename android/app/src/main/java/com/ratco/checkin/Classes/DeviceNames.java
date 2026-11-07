package com.ratco.checkin.Classes;

import java.util.ArrayList;
import java.util.Collection;
import java.util.Arrays;
import java.util.List;

/**
 * The names of the devices of a room: room number (or Suite + number) + the kind of the device + a number, for example 101Switch3.
 * The first device of the kinds that had no number (AC, DoorSensor...) keeps its old name (101AC), so what is already installed and what the
 * control device looks for is still the same; the second is 101AC2. The gateway and the power module are one in a room and have no number.
 */
public class DeviceNames {
    public static final int MAX_NUMBER = 20;

    /** the kinds, in the order of the list */
    public static final List<String> TYPES = Arrays.asList("Power", "ZGatway", "AC", "DoorSensor", "MotionSensor", "Curtain", "ServiceSwitch", "Switch", "Shutter", "IR", "Lock");
    private static final List<String> WITHOUT_NUMBER = Arrays.asList("Power", "ZGatway");
    /** the kinds whose first device has no number in its name (the old names) */
    private static final List<String> FIRST_WITHOUT_NUMBER = Arrays.asList("AC", "DoorSensor", "Curtain", "ServiceSwitch", "IR", "Lock");

    /** is the device a device of this kind (101AC, 101AC2...)? */
    public static boolean matches(String name, String prefix, String type) {
        if (name == null) {
            return false;
        }
        if (!hasNumber(type)) {
            return name.equals(prefix + type);
        }
        for (int n = 1; n <= MAX_NUMBER; n++) {
            if (name.equals(fullName(prefix, type, n))) {
                return true;
            }
        }
        return false;
    }

    public static boolean hasNumber(String type) {
        return !WITHOUT_NUMBER.contains(type);
    }

    public static String fullName(String prefix, String type, int number) {
        if (!hasNumber(type) || (number == 1 && FIRST_WITHOUT_NUMBER.contains(type))) {
            return prefix + type;
        }
        return prefix + type + number;
    }

    /** the numbers of the kind that no device of the room has yet */
    public static List<Integer> freeNumbers(String prefix, String type, Collection<String> taken) {
        List<Integer> free = new ArrayList<>();
        if (!hasNumber(type)) {
            if (!taken.contains(prefix + type)) {
                free.add(1);
            }
            return free;
        }
        for (int n = 1; n <= MAX_NUMBER; n++) {
            if (!taken.contains(fullName(prefix, type, n))) {
                free.add(n);
            }
        }
        return free;
    }

    /** the kinds that can still take a device */
    public static List<String> availableTypes(String prefix, Collection<String> taken) {
        List<String> types = new ArrayList<>();
        for (String type : TYPES) {
            if (!freeNumbers(prefix, type, taken).isEmpty()) {
                types.add(type);
            }
        }
        return types;
    }
}
