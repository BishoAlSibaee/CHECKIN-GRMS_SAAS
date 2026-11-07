package com.ratco.checkin.Classes;

import android.os.Handler;
import android.os.Looper;

import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

/**
 * What happened last in each room (a door opened, somebody came in, the air conditioner was turned on...) and which kind of device did it, for the cards of the main
 * screen. The devices say it with a text ("Room 101 door open"); the kind of the device is taken from the words of the text.
 */
public final class RoomEvents {

    public enum Kind { DOOR, WINDOW, MOTION, LOCK, POWER, AC, LIGHT, SERVICE, CURTAIN, CONNECTION, OTHER }

    public static final class Entry {
        public final String text;
        public final Kind kind;
        public final long time;

        Entry(String text, Kind kind, long time) {
            this.text = text;
            this.kind = kind;
            this.time = time;
        }
    }

    private static final Pattern ROOM_TEXT = Pattern.compile("^Room (\\d+) (.*)$");
    // the service buttons say it the other way round: "Cleanup on room 101"
    private static final Pattern TEXT_ROOM = Pattern.compile("^(.*) room (\\d+)$");
    private static final Map<Integer, Entry> last = new ConcurrentHashMap<>();
    private static final Handler handler = new Handler(Looper.getMainLooper());
    private static Runnable listener;
    private static boolean pending = false;

    private RoomEvents() {
    }

    public static void post(String action) {
        if (action == null) {
            return;
        }
        Matcher m = ROOM_TEXT.matcher(action.trim());
        int room;
        String what;
        if (m.matches()) {
            room = Integer.parseInt(m.group(1));
            what = m.group(2).trim();
        } else {
            Matcher m2 = TEXT_ROOM.matcher(action.trim());
            if (!m2.matches()) {
                return;
            }
            room = Integer.parseInt(m2.group(2));
            what = m2.group(1).trim();
        }
        if (what.isEmpty()) {
            return;
        }
        // a battery that is not low is not worth a line (30% and under is)
        if (what.toLowerCase().contains("battery")) {
            Matcher level = Pattern.compile("(\\d+)").matcher(what);
            if (level.find() && Integer.parseInt(level.group(1)) >= 30) {
                return;
            }
        }
        String shown = Character.toUpperCase(what.charAt(0)) + what.substring(1);
        if (shown.startsWith("Ac ")) {
            shown = "AC " + shown.substring(3);
        }
        Kind kind = kindOf(what);
        last.put(room, new Entry(shown, kind, System.currentTimeMillis()));
        EventLog.device(room, kind.name().toLowerCase(), kind.name().toLowerCase(), shown);
        changed();
    }

    public static Entry get(int roomNumber) {
        return last.get(roomNumber);
    }

    static Kind kindOf(String what) {
        String w = what.toLowerCase();
        if (w.contains("online") || w.contains("offline")) {
            return Kind.CONNECTION;
        }
        if (w.contains("lock")) {
            return Kind.LOCK;
        }
        if (w.contains("window")) {
            return Kind.WINDOW;
        }
        if (w.contains("door")) {
            return Kind.DOOR;
        }
        if (w.contains("microwave") || w.contains("motion") || w.contains("somebody") || w.contains("nobody") || w.contains("pir")) {
            return Kind.MOTION;
        }
        if (w.startsWith("ac ") || w.contains(" ac ") || w.contains("thermostat")) {
            return Kind.AC;
        }
        if (w.contains("power")) {
            return Kind.POWER;
        }
        if (w.contains("curtain") || w.contains("shutter")) {
            return Kind.CURTAIN;
        }
        if (w.contains("switch") || w.contains("light")) {
            return Kind.LIGHT;
        }
        if (w.contains("service") || w.contains("cleanup") || w.contains("laundry") || w.contains("dnd") || w.contains("checkout")) {
            return Kind.SERVICE;
        }
        return Kind.OTHER;
    }

    public static void setListener(Runnable r) {
        listener = r;
    }

    // the screen is asked to draw again, at most twice a second
    public static void changed() {
        if (pending) {
            return;
        }
        pending = true;
        handler.postDelayed(() -> {
            pending = false;
            Runnable l = listener;
            if (l != null) {
                l.run();
            }
        }, 500);
    }
}
