package com.ratco.checkin.Interfaces;


import com.ratco.checkin.Classes.Building;

import java.util.List;

public interface GetBuildingsCallback {
    void onSuccess(List<Building> buildings);
    void onError(String error);
}
