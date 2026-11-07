package com.ratco.checkin.Interfaces;

import com.thingclips.smart.home.sdk.bean.scene.SceneBean;

import java.util.List;

public interface CreteMoodsCallBack {
    void onSuccess(List<SceneBean> moods);
    void onFail(String error);
}
