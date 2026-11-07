package com.ratco.checkin.Interfaces;

import com.ratco.checkin.Classes.Floor;

import java.util.List;

public interface GetFloorsCallback {
    void onSuccess(List<Floor> floors);
    void onError(String error);
}
