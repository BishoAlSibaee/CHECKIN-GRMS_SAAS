package com.ratco.checkin.Interfaces;

import com.thingclips.smart.scene.model.NormalScene;

import java.util.List;

public interface GetScenesCallback {
    void onSuccess(List<NormalScene> scenes);
    void onError(String error);
}
