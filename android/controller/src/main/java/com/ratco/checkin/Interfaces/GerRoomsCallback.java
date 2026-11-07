package com.ratco.checkin.Interfaces;

import com.ratco.checkin.Classes.Room;

import java.util.List;

public interface GerRoomsCallback {
    void onSuccess(List<Room> rooms);
    void onError(String error);
}
