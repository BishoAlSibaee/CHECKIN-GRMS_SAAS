package com.ratco.checkin.Classes;

import com.ratco.checkin.Api.GrmsRequest;
import android.annotation.SuppressLint;
import android.util.Log;

import androidx.annotation.NonNull;

import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.toolbox.StringRequest;
import com.google.firebase.database.DataSnapshot;
import com.google.firebase.database.DatabaseError;
import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.ValueEventListener;
import com.ratco.checkin.Interfaces.GetStops;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.Interfaces.getReservations;
import com.ratco.checkin.MyApp;

import org.json.JSONException;
import org.json.JSONObject;
import java.text.ParseException;
import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Calendar;
import java.util.Date;
import java.util.List;
import java.util.Locale;
import java.util.Objects;
import java.util.Timer;
import java.util.TimerTask;

public class PROJECT_VARIABLES {
    public static int id;
    public static String projectName;
    public static int Hotel ;
    public static int Temp ;
    public static int Interval;
    public static int DoorWarning;
    public static int CheckinModeActive;
    public static int CheckinModeTime;
    public static String CheckinActions;
    public static int CheckoutModeActive;
    public static int CheckoutModeTime;
    public static String CheckoutActions;
    public static String WelcomeMessage;
    public static String Logo;
    public static int PoweroffClientIn;
    public static int PoweroffAfterHK;
    public static int ACSenarioActive;
    public static String OnClientBack;
    public static int HKCleanTime;
    public static String TuyaClientId;
    public static String TuyaClientSecret;
    public static int GuestApp;
    public static int PowerSaver;
    // the power scenario (the power goes off when the door was closed and nobody is in the room): on or off for the hotel, and for the booked rooms only or every room
    public static int PowerScenarioActive = 1;
    public static int PowerScenarioBookedOnly = 1;
    public static String CheckoutTime;
    public static int cleanupButton,laundryButton,dndButton,checkoutButton,lightButton;
    public static int refreshSystemTime = 24;
    public static JSONObject ServiceSwitchButtons ;
    public static ClientBackActions clientBackActions;
    public static CheckoutMood checkoutMood;
    public static CheckInMood checkInMood;
    public static boolean isGettingDevicesData;
    private static DatabaseReference ProjectVariablesRef;


    public static void getProjectVariables(RequestQueue Q, RequestCallback callback) {
        Log.d("bootingOp","variables internet");
        String url = MyApp.My_PROJECT.url + "roomsManagement/getProjectVariables";
        StringRequest re = new GrmsRequest(Request.Method.GET, url, response -> {
            Log.d("gettingProjectVariables",response);
            try {
                PROJECT_VARIABLES.setProjectVariables(response);
                callback.onSuccess();
            } catch (JSONException e) {
                if (e.getMessage() != null) {
                    Log.d("gettingProjectVariables", e.getMessage());
                }
                callback.onFail(e.getMessage());
            }
        }, error ->{
            Log.d("gettingProjectVariables",error.toString());
            callback.onFail(error.toString());
        });
        Q.add(re);
    }

    public static void getProjectVariables(PROJECT p,RequestQueue Q,RequestCallback callback) {
        String url = p.url + "roomsManagement/getProjectVariables";
        StringRequest re = new GrmsRequest(Request.Method.GET, url, response -> {
            Log.d("gettingProjectVariables",response);
            try {
                PROJECT_VARIABLES.setProjectVariables(response);
                callback.onSuccess();
            } catch (JSONException e) {
                if (e.getMessage() != null) {
                    Log.d("gettingProjectVariables", e.getMessage());
                }
                callback.onFail(e.getMessage());
            }
        }, error ->{
            Log.d("gettingProjectVariables",error.toString());
            callback.onFail(error.toString());
        });
        Q.add(re);
    }
    public static void setProjectVariables(String response) throws JSONException {
        JSONObject row = new JSONObject(response);
        PROJECT_VARIABLES.id = row.getInt("id");
        PROJECT_VARIABLES.projectName = row.getString("projectName");
        PROJECT_VARIABLES.Hotel = row.getInt("Hotel");
        PROJECT_VARIABLES.Temp = row.getInt("Temp");
        PROJECT_VARIABLES.Interval = row.getInt("Interval");
        PROJECT_VARIABLES.DoorWarning = row.getInt("DoorWarning");
        PROJECT_VARIABLES.CheckinModeActive = row.getInt("CheckinModeActive");
        PROJECT_VARIABLES.CheckinModeTime = row.getInt("CheckInModeTime");
        PROJECT_VARIABLES.CheckinActions = row.getString("CheckinActions");
        PROJECT_VARIABLES.CheckoutModeTime = row.getInt("CheckOutModeTime");
        PROJECT_VARIABLES.CheckoutActions = row.getString("CheckoutActions");
        PROJECT_VARIABLES.CheckoutModeActive = row.getInt("CheckoutModeActive");
        PROJECT_VARIABLES.WelcomeMessage = row.getString("WelcomeMessage");
        PROJECT_VARIABLES.Logo = row.getString("Logo");
        PROJECT_VARIABLES.PoweroffClientIn = row.getInt("PoweroffClientIn");
        PROJECT_VARIABLES.PoweroffAfterHK = row.getInt("PoweroffAfterHK");
        PROJECT_VARIABLES.ACSenarioActive = row.getInt("ACSenarioActive");
        PROJECT_VARIABLES.OnClientBack = row.getString("OnClientBack");
        PROJECT_VARIABLES.HKCleanTime = row.getInt("HKCleanupTime");
        PROJECT_VARIABLES.TuyaClientId = row.optString("TuyaClientId", "");
        PROJECT_VARIABLES.TuyaClientSecret = row.optString("TuyaClientSecret", "");
        PROJECT_VARIABLES.GuestApp = row.getInt("GuestApp");
        PROJECT_VARIABLES.PowerSaver = row.getInt("PowerSaver");
        PROJECT_VARIABLES.PowerScenarioActive = row.optInt("PowerScenarioActive", 1);
        PROJECT_VARIABLES.PowerScenarioBookedOnly = row.optInt("PowerScenarioBookedOnly", 1);
        PROJECT_VARIABLES.CheckoutTime = row.getString("CheckoutTime");
        PROJECT_VARIABLES.checkInMood = new CheckInMood(PROJECT_VARIABLES.CheckinActions,PROJECT_VARIABLES.CheckinModeActive);
        PROJECT_VARIABLES.checkoutMood = new CheckoutMood(PROJECT_VARIABLES.CheckoutActions,PROJECT_VARIABLES.CheckoutModeActive);
        PROJECT_VARIABLES.clientBackActions = new ClientBackActions(PROJECT_VARIABLES.OnClientBack);
        setServiceSwitchButtons(new JSONObject(row.optString("ServiceSwitchButtons", "{}").isEmpty() ? "{}" : row.optString("ServiceSwitchButtons", "{}")));
        Log.d("interval" , PROJECT_VARIABLES.Interval+" from db");
    }
    public static void setProjectVariablesFirebaseValues(DatabaseReference projectVariablesRef) {
        ProjectVariablesRef = projectVariablesRef;
        ProjectVariablesRef.child("PoweroffClientIn").setValue(PROJECT_VARIABLES.PoweroffClientIn);
        ProjectVariablesRef.child("CheckoutTime").setValue(PROJECT_VARIABLES.CheckoutTime);
        ProjectVariablesRef.child("CheckinModeActive").setValue(PROJECT_VARIABLES.CheckinModeActive);
        ProjectVariablesRef.child("CheckoutModeActive").setValue(PROJECT_VARIABLES.CheckoutModeActive);
        ProjectVariablesRef.child("ACSenarioActive").setValue(PROJECT_VARIABLES.ACSenarioActive);
        ProjectVariablesRef.child("PowerScenarioActive").setValue(PROJECT_VARIABLES.PowerScenarioActive);
        ProjectVariablesRef.child("PowerScenarioBookedOnly").setValue(PROJECT_VARIABLES.PowerScenarioBookedOnly);
        ProjectVariablesRef.child("CheckInModeTime").setValue(PROJECT_VARIABLES.CheckinModeTime);
        ProjectVariablesRef.child("CheckOutModeTime").setValue(PROJECT_VARIABLES.CheckoutModeTime);
        ProjectVariablesRef.child("CheckinActions").setValue(PROJECT_VARIABLES.CheckinActions);
        ProjectVariablesRef.child("CheckoutActions").setValue(PROJECT_VARIABLES.CheckoutActions);
        ProjectVariablesRef.child("DoorWarning").setValue(PROJECT_VARIABLES.DoorWarning);
        ProjectVariablesRef.child("HKCleanupTime").setValue(PROJECT_VARIABLES.HKCleanTime);
        ProjectVariablesRef.child("Interval").setValue(PROJECT_VARIABLES.Interval);
        ProjectVariablesRef.child("PoweroffAfterHK").setValue(PROJECT_VARIABLES.PoweroffAfterHK);
        ProjectVariablesRef.child("OnClientBack").setValue(PROJECT_VARIABLES.OnClientBack);
        ProjectVariablesRef.child("Temp").setValue(PROJECT_VARIABLES.Temp);
        Log.d("interval" , PROJECT_VARIABLES.Interval+" from set fb");
    }
    public static void setProjectVariablesFirebaseListeners(RequestCallback callback) {
        final int[] count = {0};
        final int[] max = {17};
        ProjectVariablesRef.child("PoweroffClientIn").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.PoweroffClientIn = Integer.parseInt(snapshot.getValue().toString());
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("CheckoutTime").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.CheckoutTime = snapshot.getValue().toString();
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("CheckinModeActive").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.CheckinModeActive = Integer.parseInt(snapshot.getValue().toString());
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("CheckoutModeActive").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.CheckoutModeActive = Integer.parseInt(snapshot.getValue().toString());
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("ACSenarioActive").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.setAcScenarioActive(Integer.parseInt(snapshot.getValue().toString()));
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        // the settings of the power scenario are followed while the app runs: stopping it in the settings of the reception takes effect at once
        ProjectVariablesRef.child("PowerScenarioActive").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.PowerScenarioActive = "0".equals(snapshot.getValue().toString()) ? 0 : 1;
                    EventLog.system("Power scenario is " + (PROJECT_VARIABLES.PowerScenarioActive == 1 ? "on" : "off") + " for the hotel");
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
            }
        });
        ProjectVariablesRef.child("PowerScenarioBookedOnly").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.PowerScenarioBookedOnly = "0".equals(snapshot.getValue().toString()) ? 0 : 1;
                    EventLog.system("Power scenario works in " + (PROJECT_VARIABLES.PowerScenarioBookedOnly == 1 ? "the booked rooms only" : "every room"));
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
            }
        });
        ProjectVariablesRef.child("CheckinRunner").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                PROJECT_VARIABLES.checkinRunnerEnabled = snapshot.getValue() != null && "1".equals(snapshot.getValue().toString());
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
            }
        });
        ProjectVariablesRef.child("CheckInModeTime").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.CheckinModeTime = Integer.parseInt(snapshot.getValue().toString());
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("CheckOutModeTime").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.CheckoutModeTime = Integer.parseInt(snapshot.getValue().toString());
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("CheckinActions").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.CheckinActions = snapshot.getValue().toString();
                    PROJECT_VARIABLES.checkInMood = new CheckInMood(PROJECT_VARIABLES.CheckinActions,PROJECT_VARIABLES.CheckinModeActive);
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("CheckoutActions").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.CheckoutActions = snapshot.getValue().toString();
                    PROJECT_VARIABLES.checkoutMood = new CheckoutMood(PROJECT_VARIABLES.CheckoutActions,PROJECT_VARIABLES.CheckoutModeActive);
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("DoorWarning").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.DoorWarning = Integer.parseInt(snapshot.getValue().toString());
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("HKCleanupTime").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.HKCleanTime = Integer.parseInt(snapshot.getValue().toString());
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("Interval").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    try {
                        PROJECT_VARIABLES.Interval = Integer.parseInt(snapshot.getValue().toString());
                    } catch (NumberFormatException e) {
                        Log.d("interval", "bad value " + snapshot.getValue());
                    }
                }
                Log.d("interval" , PROJECT_VARIABLES.Interval+" from fb");
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("PoweroffAfterHK").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.PoweroffAfterHK = Integer.parseInt(snapshot.getValue().toString());
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("OnClientBack").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.OnClientBack = snapshot.getValue().toString();
                    PROJECT_VARIABLES.clientBackActions = new ClientBackActions(PROJECT_VARIABLES.OnClientBack);
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("Temp").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.Temp = Integer.parseInt(snapshot.getValue().toString());
                }
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                Log.d("bootingOp","Temp error "+error.getMessage());
                callback.onFail(error.toString());
            }
        });

        ProjectVariablesRef.child("GettingDevicesData").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    PROJECT_VARIABLES.isGettingDevicesData = snapshot.getValue().toString().equals("1");
                }
                else {
                    ProjectVariablesRef.child("GettingDevicesData").setValue("0");
                }
                Log.d("bootingOp","GettingDevicesData count "+count[0]+" "+" "+PROJECT_VARIABLES.isGettingDevicesData);
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                Log.d("bootingOp","GettingDevicesData count "+error);
                callback.onFail(error.toString());
            }
        });
        ProjectVariablesRef.child("DevicesListenersWorking").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                count[0]++;

                if (snapshot.getValue() != null) {
                    Tuya.ListenersWorking = snapshot.getValue().toString().equals("1");
                }
                else {
                    ProjectVariablesRef.child("DevicesListenersWorking").setValue("1");
                }
                Log.d("bootingOp","DevicesListenersWorking count "+count[0]+" "+Tuya.ListenersWorking);
                if (count[0] == max[0]) {
                    callback.onSuccess();
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                Log.d("bootingOp","DevicesListenersWorking count "+error);
                callback.onFail(error.toString());
            }
        });
    }

    // Interval and DoorWarning are minutes everywhere (the server, the database, the memory); these give the milliseconds for a timer.
    // A value above a day is an old saved one that was already in milliseconds.
    public static long intervalMs() {
        return minutesToMs(Interval, 1);
    }

    public static long doorWarningMs() {
        return minutesToMs(DoorWarning, 0);
    }

    private static long minutesToMs(int value, int minimumMinutes) {
        if (value > 24 * 60) {
            return value;
        }
        return Math.max(minimumMinutes, value) * 60L * 1000L;
    }

    public static boolean isPowerScenarioActive() {
        return PowerScenarioActive == 1;
    }

    public static boolean isPowerScenarioBookedOnly() {
        return PowerScenarioBookedOnly == 1;
    }

    public static boolean isPowerSaverInstalled() {
        return PROJECT_VARIABLES.PowerSaver == 1;
    }
    public static void setAcScenarioActive(int ac) {
        ACSenarioActive = ac ;
    }

    // the check-in mood is run by the controller only in the hotels where this is switched on (ProjectVariables/CheckinRunner = 1 in the database; off when the key is missing)
    public static boolean checkinRunnerEnabled = false;

    public static boolean isAcScenarioActive() {
        return ACSenarioActive == 1;
    }

    public static void setDevicesListenersWorking(int working) {
        ProjectVariablesRef.child("DevicesListenersWorking").setValue(working);
    }

    boolean getCheckoutModeActive() {
        return CheckoutModeActive == 1;
    }

    boolean getCheckinModeActive() {
        return CheckinModeActive == 1;
    }

    public JSONObject getServiceSwitchButtons() {
        return ServiceSwitchButtons;
    }

    public static void setServiceSwitchButtons(JSONObject serviceSwitchButtons) throws JSONException {
        ServiceSwitchButtons = serviceSwitchButtons;
        if (serviceSwitchButtons.optInt("cleanup") != 0) {
            cleanupButton = serviceSwitchButtons.optInt("cleanup");
        }
        if (serviceSwitchButtons.optInt("laundry") != 0) {
            laundryButton = serviceSwitchButtons.optInt("laundry");
        }
        if (serviceSwitchButtons.optInt("dnd") != 0) {
            dndButton = serviceSwitchButtons.optInt("dnd");
        }
        if (serviceSwitchButtons.optInt("checkout") != 0) {
            checkoutButton = serviceSwitchButtons.optInt("checkout");
        }
        if (serviceSwitchButtons.optInt("light") != 0) {
            lightButton = serviceSwitchButtons.optInt("light");
        }
    }

    public static boolean getIsPowerOffAfterCheckout() {
        return PoweroffAfterHK == 0 ;
    }

    public static void setGettingDevicesData(boolean status) {
        if (status) {
            ProjectVariablesRef.child("GettingDevicesData").setValue("1");
        }
        else {
            ProjectVariablesRef.child("GettingDevicesData").setValue("0");
        }
    }

    public static boolean getIsProjectVariablesSaved(LocalDataStore storage) {
        return storage.getBoolean("projectVariablesSaved");
    }

    public static void saveProjectVariablesToStorage(LocalDataStore storage) {
        storage.saveInteger(PROJECT_VARIABLES.id,"projectVariablesId");
        storage.saveInteger(PROJECT_VARIABLES.ACSenarioActive,"projectVariablesACSenarioActive");
        storage.saveInteger(PROJECT_VARIABLES.CheckinModeActive,"projectVariablesCheckinModeActive");
        storage.saveInteger(PROJECT_VARIABLES.CheckinModeTime,"projectVariablesCheckinModeTime");
        storage.saveInteger(PROJECT_VARIABLES.CheckoutModeActive,"projectVariablesCheckoutModeActive");
        storage.saveInteger(PROJECT_VARIABLES.CheckoutModeTime,"projectVariablesCheckoutModeTime");
        storage.saveInteger(PROJECT_VARIABLES.checkoutButton,"projectVariablescheckoutButton");
        storage.saveInteger(PROJECT_VARIABLES.cleanupButton,"projectVariablescleanupButton");
        storage.saveInteger(PROJECT_VARIABLES.dndButton,"projectVariablesdndButton");
        storage.saveInteger(PROJECT_VARIABLES.DoorWarning,"projectVariablesDoorWarning");
        storage.saveInteger(PROJECT_VARIABLES.GuestApp,"projectVariablesGuestApp");
        storage.saveInteger(PROJECT_VARIABLES.HKCleanTime,"projectVariablesHKCleanTime");
        storage.saveInteger(PROJECT_VARIABLES.Interval,"projectVariablesInterval");
        storage.saveInteger(PROJECT_VARIABLES.laundryButton,"projectVariableslaundryButton");
        storage.saveInteger(PROJECT_VARIABLES.PoweroffAfterHK,"projectVariablesPoweroffAfterHK");
        storage.saveInteger(PROJECT_VARIABLES.PoweroffClientIn,"projectVariablesPoweroffClientIn");
        storage.saveInteger(PROJECT_VARIABLES.PowerSaver,"projectVariablesPowerSaver");
        storage.saveInteger(PROJECT_VARIABLES.Temp,"projectVariablesTemp");
        storage.saveString(PROJECT_VARIABLES.CheckinActions,"projectVariablesCheckinActions");
        storage.saveString(PROJECT_VARIABLES.CheckoutActions,"projectVariablesCheckoutActions");
        storage.saveString(PROJECT_VARIABLES.CheckoutTime,"projectVariablesCheckoutTime");
        storage.saveString(PROJECT_VARIABLES.OnClientBack,"projectVariablesOnClientBack");
        storage.saveString(PROJECT_VARIABLES.projectName,"projectVariablesprojectName");
        storage.saveString(PROJECT_VARIABLES.Logo,"projectVariablesLogo");
        storage.saveObject(PROJECT_VARIABLES.checkInMood,"projectVariablescheckInMood");
        storage.saveObject(PROJECT_VARIABLES.checkoutMood,"projectVariablescheckoutMood");
        storage.saveObject(PROJECT_VARIABLES.clientBackActions,"projectVariablesclientBackActions");
        storage.saveObject(PROJECT_VARIABLES.ServiceSwitchButtons,"projectVariablesServiceSwitchButtons");
        storage.saveBoolean(PROJECT_VARIABLES.isGettingDevicesData,"projectVariablesisGettingDevicesData");
        storage.saveBoolean(true,"projectVariablesSaved");
    }

    public static void getProjectVariablesFromStorage(LocalDataStore storage) throws JSONException {
        PROJECT_VARIABLES.id = storage.getInteger("projectVariablesId");
        PROJECT_VARIABLES.ACSenarioActive = storage.getInteger("projectVariablesACSenarioActive");
        PROJECT_VARIABLES.CheckinModeActive = storage.getInteger("projectVariablesCheckinModeActive");
        PROJECT_VARIABLES.CheckinModeTime = storage.getInteger("projectVariablesCheckinModeTime");
        PROJECT_VARIABLES.CheckoutModeActive = storage.getInteger("projectVariablesCheckoutModeActive");
        PROJECT_VARIABLES.CheckoutModeTime = storage.getInteger("projectVariablesCheckoutModeTime");
        PROJECT_VARIABLES.checkoutButton = storage.getInteger("projectVariablescheckoutButton");
        PROJECT_VARIABLES.cleanupButton = storage.getInteger("projectVariablescleanupButton");
        PROJECT_VARIABLES.dndButton = storage.getInteger("projectVariablesdndButton");
        PROJECT_VARIABLES.DoorWarning = storage.getInteger("projectVariablesDoorWarning");
        PROJECT_VARIABLES.GuestApp = storage.getInteger("projectVariablesGuestApp");
        PROJECT_VARIABLES.HKCleanTime = storage.getInteger("projectVariablesHKCleanTime");
        PROJECT_VARIABLES.Interval = storage.getInteger("projectVariablesInterval");
        PROJECT_VARIABLES.laundryButton = storage.getInteger("projectVariableslaundryButton");
        PROJECT_VARIABLES.PoweroffAfterHK = storage.getInteger("projectVariablesPoweroffAfterHK");
        PROJECT_VARIABLES.PoweroffClientIn = storage.getInteger("projectVariablesPoweroffClientIn");
        PROJECT_VARIABLES.PowerSaver = storage.getInteger("projectVariablesPowerSaver");
        PROJECT_VARIABLES.Temp = storage.getInteger("projectVariablesTemp");
        PROJECT_VARIABLES.isGettingDevicesData = storage.getBoolean("projectVariablesisGettingDevicesData");
        PROJECT_VARIABLES.CheckinActions = storage.getString("projectVariablesCheckinActions");
        PROJECT_VARIABLES.CheckoutActions = storage.getString("projectVariablesCheckoutActions");
        PROJECT_VARIABLES.CheckoutTime = storage.getString("projectVariablesCheckoutTime");
        PROJECT_VARIABLES.OnClientBack = storage.getString("projectVariablesOnClientBack");
        PROJECT_VARIABLES.projectName = storage.getString("projectVariablesprojectName");
        PROJECT_VARIABLES.Logo = storage.getString("projectVariablesLogo");
        PROJECT_VARIABLES.checkInMood = (CheckInMood) storage.getObject("projectVariablescheckInMood", CheckInMood.class);
        PROJECT_VARIABLES.checkoutMood = (CheckoutMood) storage.getObject("projectVariablescheckoutMood", CheckoutMood.class);
        PROJECT_VARIABLES.clientBackActions = (ClientBackActions) storage.getObject("projectVariablesclientBackActions", ClientBackActions.class);
        PROJECT_VARIABLES.ServiceSwitchButtons = (JSONObject) storage.getObject("projectVariablesServiceSwitchButtons",JSONObject.class);
        setServiceSwitchButtons(PROJECT_VARIABLES.ServiceSwitchButtons);
    }

    public static void deleteProjectVariablesFromStorage(LocalDataStore storage) {
        storage.deleteObject("projectVariablesId");
        storage.deleteObject("projectVariablesACSenarioActive");
        storage.deleteObject("projectVariablesCheckinModeActive");
        storage.deleteObject("projectVariablesCheckinModeTime");
        storage.deleteObject("projectVariablesCheckoutModeActive");
        storage.deleteObject("projectVariablesCheckoutModeTime");
        storage.deleteObject("projectVariablescheckoutButton");
        storage.deleteObject("projectVariablescleanupButton");
        storage.deleteObject("projectVariablesdndButton");
        storage.deleteObject("projectVariablesDoorWarning");
        storage.deleteObject("projectVariablesGuestApp");
        storage.deleteObject("projectVariablesHKCleanTime");
        storage.deleteObject("projectVariablesInterval");
        storage.deleteObject("projectVariableslaundryButton");
        storage.deleteObject("projectVariablesPoweroffAfterHK");
        storage.deleteObject("projectVariablesPoweroffClientIn");
        storage.deleteObject("projectVariablesPowerSaver");
        storage.deleteObject("projectVariablesTemp");
        storage.deleteObject("projectVariablesCheckinActions");
        storage.deleteObject("projectVariablesCheckoutActions");
        storage.deleteObject("projectVariablesCheckoutTime");
        storage.deleteObject("projectVariablesOnClientBack");
        storage.deleteObject("projectVariablesprojectName");
        storage.deleteObject("projectVariablesLogo");
        storage.deleteObject("projectVariablescheckInMood");
        storage.deleteObject("projectVariablescheckoutMood");
        storage.deleteObject("projectVariablesclientBackActions");
        storage.deleteObject("projectVariablesServiceSwitchButtons");
        storage.deleteObject("projectVariablesisGettingDevicesData");
        storage.deleteObject("projectVariablesSaved");
    }

    public static void getServerStops(GetStops callback) {
        final int[] counter = {0};
        List<String> times= new ArrayList<>();
        final ServerStop[] stop = new ServerStop[1];
        ProjectVariablesRef.child("Stops").addListenerForSingleValueEvent(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                if (snapshot.child("counter").getValue() != null) {
                    counter[0] = Integer.parseInt(Objects.requireNonNull(snapshot.child("counter").getValue()).toString());
                }
                else {
                    ProjectVariablesRef.child("Stops").child("counter").setValue(0);
                }
                if (snapshot.child("times").getValue() != null) {
                    for (DataSnapshot s : snapshot.child("times").getChildren()) {
                        times.add(Objects.requireNonNull(s.getValue()).toString());
                    }
                }
                stop[0] = new ServerStop(counter[0],times);
                callback.onSuccess(stop[0]);
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onError(error.toString());
            }
        });
    }

    public static void addServerStop() {
        ProjectVariablesRef.child("Stops").addListenerForSingleValueEvent(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                String dateTime = Calendar.getInstance().get(Calendar.YEAR)+"-"+Calendar.getInstance().get(Calendar.MONTH)+"-"+(Calendar.getInstance().get(Calendar.DAY_OF_MONTH)+1)+" "+Calendar.getInstance().get(Calendar.HOUR_OF_DAY)+":"+Calendar.getInstance().get(Calendar.MINUTE);
                if (snapshot.child("counter").getValue() != null) {
                    int count =  Integer.parseInt(Objects.requireNonNull(snapshot.child("counter").getValue()).toString());
                    count++;
                    ProjectVariablesRef.child("Stops").child("counter").setValue(count);
                    ProjectVariablesRef.child("Stops").child("times").child(String.valueOf(count)).setValue(dateTime);
                    ProjectVariablesRef.child("Stops").child("status").setValue("stop");
                }
                else {
                    ProjectVariablesRef.child("Stops").child("counter").setValue(1);
                    ProjectVariablesRef.child("Stops").child("times").child("1").setValue(dateTime);
                    ProjectVariablesRef.child("Stops").child("status").setValue("stop");
                }

            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {

            }
        });
    }

    public static void addServerStart() {
        ProjectVariablesRef.child("Stops").addListenerForSingleValueEvent(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                String dateTime = Calendar.getInstance().get(Calendar.YEAR)+"-"+Calendar.getInstance().get(Calendar.MONTH)+"-"+(Calendar.getInstance().get(Calendar.DAY_OF_MONTH)+1)+" "+Calendar.getInstance().get(Calendar.HOUR_OF_DAY)+":"+Calendar.getInstance().get(Calendar.MINUTE);
                if (snapshot.child("counter").getValue() != null) {
                    int count =  Integer.parseInt(Objects.requireNonNull(snapshot.child("counter").getValue()).toString());
                    count++;
                    ProjectVariablesRef.child("Stops").child("counter").setValue(count);
                    ProjectVariablesRef.child("Stops").child("times").child(String.valueOf(count)).setValue(dateTime);
                    ProjectVariablesRef.child("Stops").child("status").setValue("start");
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {

            }
        });
    }

    public static void setOnReservationExpirePowerOff(RequestQueue queue,List<Room> rooms) {
        Log.d("setPowerOfOnResExpire", "started");
        Timer t = new Timer();
        Calendar calendar = Calendar.getInstance(Locale.getDefault());
        String date = calendar.get(Calendar.YEAR)+"-"+(calendar.get(Calendar.MONTH)+1)+"-"+calendar.get(Calendar.DAY_OF_MONTH);
        String dateTime = date+" "+PROJECT_VARIABLES.CheckoutTime;
        Log.d("setPowerOfOnResExpire", dateTime);
        @SuppressLint("SimpleDateFormat") SimpleDateFormat formatter = new SimpleDateFormat("yyyy-MM-dd HH:mm:ss");
        try {
            Date dd = formatter.parse(dateTime);
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    Reservation.getTodayExpireReservations(queue, new getReservations() {
                        @Override
                        public void onSuccess(List<Reservation> reservations) {
                            Log.d("setPowerOfOnResExpire", "reservations "+reservations.size());
                            List<Room> rooms = new ArrayList<>();
                            for (Reservation res : reservations) {
                                rooms.addAll(res.getMyRooms(rooms));
                            }
                            Log.d("setPowerOfOnResExpire", "power off client in "+PROJECT_VARIABLES.PoweroffClientIn);
                            if (PROJECT_VARIABLES.PoweroffClientIn == 1) {
                                Log.d("setPowerOfOnResExpire", "power "+PROJECT_VARIABLES.PoweroffAfterHK);
                                for (Room r : rooms) {
                                    if (PROJECT_VARIABLES.PoweroffAfterHK == 1) {
                                    }
                                    else if (PROJECT_VARIABLES.PoweroffAfterHK == 0) {

                                    }
                                }
                            }

                        }

                        @Override
                        public void onFailed(String error) {
                            Log.d("setPowerOfOnResExpire", "reservations "+error);
                        }
                    });
                }
            },dd,1000 * 60 * 60 * 24);

        }
        catch (ParseException e) {
            Log.d("setPowerOfOnResExpire", Objects.requireNonNull(e.getMessage()));
        }
    }

}
