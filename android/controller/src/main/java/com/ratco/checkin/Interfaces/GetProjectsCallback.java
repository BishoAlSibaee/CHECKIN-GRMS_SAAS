package com.ratco.checkin.Interfaces;

import com.ratco.checkin.Classes.PROJECT;

import java.util.List;

public interface GetProjectsCallback {
    void onSuccess(List<PROJECT> projects);
    void onError(String error);
}
