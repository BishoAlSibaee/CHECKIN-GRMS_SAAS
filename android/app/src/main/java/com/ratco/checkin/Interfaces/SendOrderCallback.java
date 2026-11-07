package com.ratco.checkin.Interfaces;

public interface SendOrderCallback {
    void onSuccess(String result);
    void onFailed(String error);

}
