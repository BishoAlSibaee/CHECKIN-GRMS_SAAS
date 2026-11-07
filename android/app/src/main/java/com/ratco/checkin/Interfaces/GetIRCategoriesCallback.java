package com.ratco.checkin.Interfaces;

import com.ratco.checkin.Classes.IRCategory;

import java.util.List;

public interface GetIRCategoriesCallback {
    void onSuccess(List<IRCategory> categories);
    void onError(String errorMessage);
}
