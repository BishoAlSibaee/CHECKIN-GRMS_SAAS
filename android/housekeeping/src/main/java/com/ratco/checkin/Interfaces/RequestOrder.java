package com.ratco.checkin.Interfaces;

public interface RequestOrder {
    void onSuccess(String token);

    void onFailed(String error);
}
