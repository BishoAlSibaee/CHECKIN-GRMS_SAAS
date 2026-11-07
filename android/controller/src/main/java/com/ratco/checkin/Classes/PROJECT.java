package com.ratco.checkin.Classes;

import com.ratco.checkin.Api.GrmsRequest;
import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.toolbox.StringRequest;
import com.ratco.checkin.Interfaces.GetBuildingsCallback;
import com.ratco.checkin.MyApp;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

public class PROJECT {

    String getBuildingsUrl = "roomsManagement/getbuildings";

    public int id ;
    public String projectName ;
    public String city ;
    public String salesman ;
    // the accounts of the smart home cloud come from the server when the device starts: they are never saved in the phone (transient)
    public transient String TuyaUser;
    public transient String TuyaPassword;
    public transient String LockUser;
    public transient String LockPassword;
    public String url;
    static String myToken;
    public List<Building> buildingList;
    public List<Floor> floorList;
    public List<Suite> suiteList;
    public List<Room> roomList;
    public List<Elevator> elevatorList;



    public PROJECT(int id, String projectName, String city, String salesman, String tuyaUser, String tuyaPassword, String lockUser, String lockPassword, String url) {
        this.id = id;
        this.projectName = projectName;
        this.city = city;
        this.salesman = salesman;
        TuyaUser = tuyaUser;
        TuyaPassword = tuyaPassword;
        LockUser = lockUser;
        LockPassword = lockPassword;
        this.url = url;
        buildingList = new ArrayList<>();
        floorList = new ArrayList<>();
        suiteList = new ArrayList<>();
        roomList = new ArrayList<>();
        elevatorList = new ArrayList<>();
    }

    public List<PROJECT> makeProjectsList (List<Object> list) {
        List<PROJECT> projects = new ArrayList<>();
        for (int i=0;i<list.size();i++) {
            PROJECT x = (PROJECT) list.get(i);
            projects.add(x);
        }
        return projects ;
    }

    public PROJECT getMyProject(int project_id,List<PROJECT> projects) {
        for (PROJECT p : projects) {
            if (p.id == project_id) {
                return p;
            }
        }
        return null;
    }

    // the project of this device: the hotel of its code, on the server of the app (the node of the database is set when the device signs in)
    public static PROJECT fromConfig(android.content.Context c) {
        return new PROJECT(0, com.ratco.checkin.Api.HotelConfig.hotel(c), "", "", "", "", "", "", com.ratco.checkin.Api.HotelConfig.server(c));
    }

    public void getProjectData(RequestQueue queue, GetBuildingsCallback result) {
        roomList = new ArrayList<>();
        suiteList = new ArrayList<>();
        elevatorList = new ArrayList<>();
        floorList = new ArrayList<>();
        buildingList = new ArrayList<>();
        queue.add(new GrmsRequest(Request.Method.GET, MyApp.My_PROJECT.url+"roomsManagement/getbuildings", response -> {
            try {
                List<Building> buildings = new ArrayList<>();
                JSONArray arr = new JSONArray(response);
                for (int i=0;i<arr.length();i++) {
                    JSONObject row = arr.getJSONObject(i);
                    Building b = new Building(row);
                    buildings.add(b);
                    JSONArray eleArr = row.getJSONArray("elevators");
                    for (int j =0; j < eleArr.length();j++) {
                        b.elevatorsList.add(new Elevator(eleArr.getJSONObject(j)));
                    }

                    JSONArray floorsArr = row.getJSONArray("floors");
                    for (int j =0; j < floorsArr.length();j++) {
                        Floor f = new Floor(floorsArr.getJSONObject(j));
                        b.floorsList.add(f);
                        roomList.addAll(f.roomsList);
                        suiteList.addAll(f.suitesList);
                    }
                }
                for (Building b : buildings) {
                    floorList.addAll(b.floorsList);
                    elevatorList.addAll(b.elevatorsList);
                }
                buildingList = buildings;
                result.onSuccess(buildings);
            } catch (JSONException e) {
                result.onError(e.getMessage());
            }
        }, error -> result.onError(error.toString())));
    }
}

