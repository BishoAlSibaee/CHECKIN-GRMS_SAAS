package com.ratco.checkin.Classes;

import com.google.firebase.database.DatabaseReference;

/** A room as the restaurant needs it: its number, its place, and its node in the database (where the new orders are announced). */
public class ROOM {
    public int id;
    public int RoomNumber;
    public int Building;
    public int Floor;
    private DatabaseReference FireRoom;

    public ROOM(int id, int roomNumber, int building, int floor) {
        this.id = id;
        this.RoomNumber = roomNumber;
        this.Building = building;
        this.Floor = floor;
    }

    public void setFireRoom(DatabaseReference fireRoom) {
        FireRoom = fireRoom;
    }

    public DatabaseReference getFireRoom() {
        return FireRoom;
    }
}
