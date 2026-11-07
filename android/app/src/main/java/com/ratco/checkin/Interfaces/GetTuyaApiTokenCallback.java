package com.ratco.checkin.Interfaces;

public interface GetTuyaApiTokenCallback {
    void onSuccess(String token);
    void onFailed(String error);
}
