package com.ratco.checkin.Interfaces;

import com.ratco.checkin.Classes.restaurant_order_unit;

public interface RestaurantOrderCallback {
    void onSuccess(restaurant_order_unit order);
    void onFail(String error);
}
