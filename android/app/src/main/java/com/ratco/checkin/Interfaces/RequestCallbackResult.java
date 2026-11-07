package com.ratco.checkin.Interfaces;

public interface RequestCallbackResult {
    void onSuccess(String result);
    void onFail(String error);
}
