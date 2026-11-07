package com.ratco.checkin.Classes;

import org.json.JSONException;
import org.json.JSONObject;

public class CheckoutMood {

    boolean power ;
    boolean lights ;
    boolean ac ;
    boolean curtain ;

    int active;

    public CheckoutMood(String actions,int active) {
        if (actions != null) {
            try {
                JSONObject res = new JSONObject(actions);
                power = res.getBoolean("power");
                lights = res.getBoolean("lights");
                ac = res.getBoolean("ac");
                curtain = res.getBoolean("curtain");
            } catch (JSONException e) {
                e.printStackTrace();
            }
        }
    }

    public boolean isActive() {
        return active > 0;
    }

    public boolean isLights() {
        return lights;
    }

    public boolean isAc() {
        return ac;
    }

    public boolean isCurtain() {
        return curtain;
    }

    public boolean isPower() {
        return power;
    }

    public void startCheckoutMood(Room room) {
        if (PROJECT_VARIABLES.checkoutMood.isActive()) {
            if (PROJECT_VARIABLES.getIsPowerOffAfterCheckout()) {
            }
            else {
            }
        }
        else {
            if (PROJECT_VARIABLES.getIsPowerOffAfterCheckout()) {
            }
            else {
            }
        }
    }
}
