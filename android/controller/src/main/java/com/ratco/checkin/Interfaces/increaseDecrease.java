package com.ratco.checkin.Interfaces;


import com.thingclips.smart.sdk.api.IResultCallback;

public interface increaseDecrease {
    void increase(IResultCallback result);
    void decrease(IResultCallback result);

    void setTemp(int temp,IResultCallback result);
}
