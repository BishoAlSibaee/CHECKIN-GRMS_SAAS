package com.ratco.checkin.Classes;

import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.ValueEventListener;

import java.util.ArrayList;
import java.util.List;

/**
 * The listeners of the database that the main screen opens (one for each room and kind of order). They are kept here so that all of them
 * can be closed together: when the rooms of the employee are loaded again, and when the screen is closed.
 */
public class RoomWatchers {
    private final List<Runnable> closers = new ArrayList<>();

    public synchronized void watch(DatabaseReference reference, ValueEventListener listener) {
        reference.addValueEventListener(listener);
        closers.add(() -> reference.removeEventListener(listener));
    }

    public synchronized void clear() {
        for (Runnable closer : closers) {
            closer.run();
        }
        closers.clear();
    }

    public synchronized int count() {
        return closers.size();
    }
}
