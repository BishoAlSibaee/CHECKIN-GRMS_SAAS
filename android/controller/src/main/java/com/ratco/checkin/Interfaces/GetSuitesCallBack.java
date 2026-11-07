package com.ratco.checkin.Interfaces;

import com.ratco.checkin.Classes.Suite;

import java.util.List;

public interface GetSuitesCallBack {
    void onSuccess(List<Suite> suites);
    void onError(String error);
}
