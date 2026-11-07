package com.ratco.checkin.Classes;

import com.google.firebase.database.DataSnapshot;
import com.google.firebase.database.DatabaseError;
import com.google.firebase.database.FirebaseDatabase;
import com.google.firebase.database.ValueEventListener;

/** The state of the control device in one place (the strip of the main screen reads it). */
public final class Health {
    public static volatile boolean firebaseConnected = false;
    public static volatile boolean booted = false;
    public static volatile int online = 0;
    public static volatile int total = 0;
    // the names of the devices that do not answer (shown in the chip of the devices)
    public static volatile String offlineNames = "";
    public static volatile long canaryOkAt = 0;
    public static volatile long canaryFailedAt = 0;
    public static volatile long canaryMs = 0;
    private static boolean watching = false;

    private Health() {
    }

    // the connection to the database (it works before any sign in)
    public static synchronized void watchDatabase() {
        if (watching) {
            return;
        }
        watching = true;
        FirebaseDatabase.getInstance().getReference(".info/connected").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(DataSnapshot snapshot) {
                firebaseConnected = Boolean.TRUE.equals(snapshot.getValue(Boolean.class));
            }

            @Override
            public void onCancelled(DatabaseError error) {
            }
        });
    }
}
