package com.ratco.checkin.Interfaces;


import com.ratco.checkin.Classes.ServerStop;

public interface GetStops {
    void onSuccess(ServerStop stop);
    void onError(String error);
}
