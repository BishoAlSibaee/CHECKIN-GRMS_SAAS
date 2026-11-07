package com.ratco.checkin.Interfaces;

public interface RequestCallback {

    void onSuccess();
    void onFail(String error);
}
