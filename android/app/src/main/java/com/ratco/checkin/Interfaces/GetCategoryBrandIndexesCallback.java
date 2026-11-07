package com.ratco.checkin.Interfaces;

import com.ratco.checkin.Classes.IRIndex;

import java.util.List;

public interface GetCategoryBrandIndexesCallback {
    void onSuccess(List<IRIndex> indexes);
    void onError(String error);
}
