package com.ratco.checkin.Classes;

/**
 * Is a Tuya device of this room (or suite) a device of this kind? The installer app names a device: prefix (101 or Suite450) + kind + number,
 * for example 101Switch3. The first device of the kinds that had no number keeps the old name (101AC); the others have the number from 2 to 20 (101AC2).
 */
public class DeviceNameMatch {
    public static final int MAX_NUMBER = 20;

    public static boolean matches(String name, String prefix, String kind) {
        if (name == null) {
            return false;
        }
        String start = prefix + kind;
        if (name.equals(start)) {
            return true;
        }
        if (!name.startsWith(start) || name.length() == start.length()) {
            return false;
        }
        String number = name.substring(start.length());
        if (number.length() > 2 || number.charAt(0) == '0') {
            return false;
        }
        for (int i = 0; i < number.length(); i++) {
            if (!Character.isDigit(number.charAt(i))) {
                return false;
            }
        }
        int n = Integer.parseInt(number);
        return n >= 1 && n <= MAX_NUMBER;
    }
}
