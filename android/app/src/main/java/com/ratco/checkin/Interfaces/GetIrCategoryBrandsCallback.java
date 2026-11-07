package com.ratco.checkin.Interfaces;

import com.ratco.checkin.Classes.IRBrand;

import java.util.List;

public interface GetIrCategoryBrandsCallback {
    void onSuccess(List<IRBrand> brands);
    void onError(String message);
}
