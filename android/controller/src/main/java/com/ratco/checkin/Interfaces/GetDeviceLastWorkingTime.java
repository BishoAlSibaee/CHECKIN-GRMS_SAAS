package com.ratco.checkin.Interfaces;

public interface GetDeviceLastWorkingTime {
    void onSuccess(Long time);
    void onError(String error);
}
