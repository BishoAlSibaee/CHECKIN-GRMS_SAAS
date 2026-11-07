package com.ratco.checkin.Classes;

import com.ratco.checkin.Api.GrmsRequest;
import android.util.Log;

import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.Response;
import com.android.volley.VolleyError;
import com.android.volley.toolbox.StringRequest;
import com.ratco.checkin.Interfaces.getReservations;
import com.ratco.checkin.MyApp;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;
import java.util.ArrayList;
import java.util.List;

public class Reservation {
    int id;
    int RoomNumber;
    int ClientId;
    int RoomOrSuite;
    int MultiRooms;
    String AddRoomNumber;
    String AddRoomId;
    String StartDate;
    int Nights;
    String EndDate;
    int BuildingNo;
    int Floor;
    String ClientFirstName;
    String ClientLastName;
    String IdType;
    int IdNumber;
    String MobileNumber;
    String Email;
    int GuestControl;

    public Reservation(JSONObject reservationObject) {
        try {
            id = reservationObject.getInt("id");
            RoomNumber = reservationObject.getInt("RoomNumber");
            ClientId = reservationObject.getInt("ClientId");
            RoomOrSuite = reservationObject.getInt("RoomOrSuite");
            MultiRooms = reservationObject.getInt("MultiRooms");
            AddRoomNumber = reservationObject.getString("AddRoomNumber");
            AddRoomId = reservationObject.getString("AddRoomId");
            StartDate = reservationObject.getString("StartDate");
            Nights = reservationObject.getInt("Nights");
            EndDate = reservationObject.getString("EndDate");
            BuildingNo = reservationObject.getInt("BuildingNo");
            Floor = reservationObject.getInt("Floor");
            ClientFirstName = reservationObject.getString("ClientFirstName");
            ClientLastName = reservationObject.getString("ClientLastName");
            IdType = reservationObject.getString("IdType");
            IdNumber = reservationObject.getInt("IdNumber");
            MobileNumber = reservationObject.getString("MobileNumber");
            Email = reservationObject.getString("Email");
            GuestControl = reservationObject.getInt("GuestControl");
        }
        catch (JSONException e) {
            throw new RuntimeException(e);
        }
    }

    public List<Room> getMyRooms(List<Room> allRooms) {
        List<Room> myRooms = new ArrayList<>();
        if (RoomOrSuite == 1) {
            for (Room r : allRooms) {
                if (r.RoomNumber == RoomNumber) {
                    myRooms.add(r);
                }
            }
        }
        else if (RoomOrSuite == 2) {
            for (Room r : allRooms) {
                if (r.SuiteNumber == RoomNumber) {
                    myRooms.add(r);
                }
            }
        }

        if (MultiRooms == 1) {
            String[] additionalRoomsNumbers = AddRoomNumber.split("-");
            for (String n :additionalRoomsNumbers) {
                for (Room r : allRooms) {
                    if (r.RoomNumber == Integer.parseInt(n)) {
                        myRooms.add(r);
                    }
                }
            }
        }
        return myRooms;
    }

    public static void getTodayExpireReservations(RequestQueue queue, getReservations callback) {
        Log.d("setPowerOfOnResExpire", "get reservations "+ MyApp.My_PROJECT.url);
        queue.add(new GrmsRequest(Request.Method.GET, MyApp.My_PROJECT.url+"reservations/getTodayCheckoutReservations", new Response.Listener<String>() {
            @Override
            public void onResponse(String response) {
                Log.d("setPowerOfOnResExpire", "get reservations resp "+response);
                List<Reservation> reservations = new ArrayList<>();
                try {
                    JSONArray arr = new JSONArray(response);
                    for (int i=0;i<arr.length();i++) {
                        reservations.add(new Reservation(arr.getJSONObject(i)));
                    }
                } catch (JSONException e) {
                    callback.onFailed(e.getMessage());
                }
                callback.onSuccess(reservations);
            }
        }, new Response.ErrorListener() {
            @Override
            public void onErrorResponse(VolleyError error) {
                callback.onFailed(error.toString());
            }
        }));
    }
}
