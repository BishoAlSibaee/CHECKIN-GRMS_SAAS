package com.ratco.checkin.Classes;

import android.util.Log;

import com.ratco.checkin.Interfaces.GetReservationType;
import com.ratco.checkin.MyApp;
import com.thingclips.smart.sdk.api.IResultCallback;

import org.json.JSONException;
import org.json.JSONObject;
import java.util.Objects;

public class CheckInMood {

    int active;
    boolean power ;
    boolean lights ;
    boolean ac ;
    boolean curtain ;
    // run the mood when the guest first opens the door of the room instead of at the booking (an optional key of the actions: older settings do not have it)
    boolean onFirstDoorOpen ;

    public CheckInMood(String actions,int active) {
        this.active = active;
        if (actions != null) {
            try {
                JSONObject res = new JSONObject(actions);
                power = res.optBoolean("power", false);
                lights = res.optBoolean("lights", false);
                ac = res.optBoolean("ac", false);
                curtain = res.optBoolean("curtain", false);
                onFirstDoorOpen = res.optBoolean("onFirstDoorOpen", false);
            } catch (JSONException e) {
                Log.d("checkinMoodError", Objects.requireNonNull(e.getMessage()));
            }
        }
    }

    public boolean isActive() {
        return this.active > 0;
    }

    public boolean isPower() {
        return power;
    }

    public boolean isLights() {
        return lights;
    }

    public boolean isCurtain() {
        return curtain;
    }

    public boolean isAc() {
        return ac;
    }

    public boolean isOnFirstDoorOpen() {
        return onFirstDoorOpen;
    }

    public void startCheckInMood(Room room) {
        Log.d("checkinMood"+room.RoomNumber,"checkin mood run");
    }
    public void startCheckInMoodSuite(Suite suite) {

    }

    public void startPowerOnMood(Room room) {
        room.getRoomReservationType(new GetReservationType() {
            @Override
            public void onSuccess(int type) {
                if (type == 1) {
                    // by link
                    Log.d("powerOnMood"+room.RoomNumber,"reservation type is link");
                    room.powerOnRoom(new IResultCallback() {
                        @Override
                        public void onError(String code, String error) {
                        }

                        @Override
                        public void onSuccess() {
                            Log.d("powerOnMood"+room.RoomNumber,"power on success");
                        }
                    });
                }
                else if (type == 0) {
                    // by card
                    Log.d("powerOnMood"+room.RoomNumber,"reservation type is card");
                    if (isActive()) {
                        Log.d("powerOnMood"+room.RoomNumber,"mood is active");
                        if (isPower()) {
                            Log.d("powerOnMood"+room.RoomNumber,"power is active");
                            room.powerOnRoom(new IResultCallback() {
                                @Override
                                public void onError(String code, String error) {
                                    Log.d("powerOnMood"+room.RoomNumber,error);
                                }

                                @Override
                                public void onSuccess() {
                                    Log.d("powerOnMood"+room.RoomNumber,"power success "+PROJECT_VARIABLES.CheckinModeTime);
                                }
                            });
                        }
                        else {
                            Log.d("powerOnMood"+room.RoomNumber,"power is inactive");
                        }
                    }
                    else {

                    }
                }
            }

            @Override
            public void onError(String error) {
            }
        });
    }

    public void startCheckInMood(Room room, IResultCallback result) {
        if (MyApp.My_PROJECT.projectName.equals("P0007")) {
            if (isActive()) {
                if (isPower()) {
                    room.powerOnRoom(new IResultCallback() {
                        @Override
                        public void onError(String code, String error) {
                            Log.e("checkinMood","code: "+code+" , error: "+error);
                            result.onError(code,error);
                        }

                        @Override
                        public void onSuccess() {
                            result.onSuccess();
                            Log.d("checkinMood","checkin mood success on "+room.RoomNumber+" room");
                        }
                    });
                }
                else {
                }
            }
        }
        else {
            room.getRoomReservationType(new GetReservationType() {
                @Override
                public void onSuccess(int type) {
                    if (type == 1) {
                        // by link
                        room.powerOnRoom(new IResultCallback() {
                            @Override
                            public void onError(String code, String error) {

                            }

                            @Override
                            public void onSuccess() {

                            }
                        });
                    }
                    else if (type == 0) {
                        // by card
                    }
                }

                @Override
                public void onError(String error) {

                }
            });
        }
//        if (isActive()) {
//            if (isPower()) {
//                room.powerOnRoom(new IResultCallback() {
//                    @Override
//                    public void onError(String code, String error) {
//                        Log.e("checkinMood","code: "+code+" , error: "+error);
//                        result.onError(code,error);
//                    }
//
//                    @Override
//                    public void onSuccess() {
//                        if (isLights()) {
//                            room.turnLightsOn();
//                        }
//                        if (isCurtain()) {
//                            room.openCurtain();
//                        }
//                        if (isAc()) {
//                            room.turnAcOn();
//                        }
//                        result.onSuccess();
//                        Log.d("checkinMood","checkin mood success on "+room.RoomNumber+" room");
//                    }
//                });
//            }
//            else {
//                room.powerByCardRoom(new IResultCallback() {
//                    @Override
//                    public void onError(String code, String error) {
//                        Log.e("checkinMood","code: "+code+" , error: "+error);
//                        result.onError(code,error);
//                    }
//
//                    @Override
//                    public void onSuccess() {
//                        Log.d("checkinMood","checkin mood success on "+room.RoomNumber+" room");
//                        result.onSuccess();
//                    }
//                });
//            }
//        }
//        else {
//            result.onError("no code","checkin mood is inactive");
//        }
    }

}
