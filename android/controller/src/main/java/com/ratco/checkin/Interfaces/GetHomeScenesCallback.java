package com.ratco.checkin.Interfaces;

import com.thingclips.smart.scene.model.NormalScene;

import java.util.List;

public interface GetHomeScenesCallback {
    void onSuccess(List<NormalScene> scenes);
    void inFail(String error);
}
