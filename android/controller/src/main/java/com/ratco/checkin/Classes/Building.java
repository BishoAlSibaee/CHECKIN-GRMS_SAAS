package com.ratco.checkin.Classes;

import com.ratco.checkin.Api.GrmsRequest;
import android.util.Log;

import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.toolbox.StringRequest;
import com.ratco.checkin.Classes.DBs.PropertyDB;
import com.ratco.checkin.Interfaces.GetBuildingsCallback;
import com.ratco.checkin.MyApp;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;

public class Building {

    static final String getBuildingsUrl = "roomsManagement/getbuildings";

    public int id;
    public int projectId;
    public int buildingNo;
    public String buildingName;
    public int floorsNumber;
    public List<Floor> floorsList;
    public List<Elevator> elevatorsList;


    public Building(int id, int projectId, int buildingNo, String buildingName, int floorsNumber) {
        this.id = id;
        this.projectId = projectId;
        this.buildingNo = buildingNo;
        this.buildingName = buildingName;
        this.floorsNumber = floorsNumber;
    }

    public Building(JSONObject jsonBuilding) throws JSONException {
        this.id = jsonBuilding.getInt("id");
        this.projectId = jsonBuilding.getInt("projectId");
        this.buildingNo = jsonBuilding.getInt("buildingNo");
        this.buildingName = jsonBuilding.getString("buildingName");
        this.floorsNumber = jsonBuilding.getInt("floorsNumber");
        this.floorsList = new ArrayList<>();
        this.elevatorsList = new ArrayList<>();
    }

    void setFloors(List<Floor> floors) {
        this.floorsList = floors;
    }

    public static void getBuildings(RequestQueue queue, PropertyDB db, GetBuildingsCallback result) {
        Log.d("bootingOp","buildings internet");
        queue.add(new GrmsRequest(Request.Method.GET, MyApp.My_PROJECT.url+getBuildingsUrl, response -> {
            try {
                List<Building> buildings = new ArrayList<>();
                JSONArray arr = new JSONArray(response);
                for (int i=0;i<arr.length();i++) {
                    JSONObject row = arr.getJSONObject(i);
                    buildings.add(new Building(row));
                }
                result.onSuccess(buildings);
            } catch (JSONException e) {
                result.onError(e.getMessage());
            }
        }, error -> result.onError(error.toString())));

    }

    public static void getBuildings(PROJECT p,RequestQueue queue, GetBuildingsCallback result) {
        queue.add(new GrmsRequest(Request.Method.GET, p.url+getBuildingsUrl, response -> {
            try {
                List<Building> buildings = new ArrayList<>();
                JSONArray arr = new JSONArray(response);
                for (int i=0;i<arr.length();i++) {
                    JSONObject row = arr.getJSONObject(i);
                    buildings.add(new Building(row));
                }
                result.onSuccess(buildings);
            } catch (JSONException e) {
                result.onError(e.getMessage());
            }
        }, error -> result.onError(error.toString())));
    }

    public static void saveBuildingsToStorage(LocalDataStore storage,List<Building> buildings) {
        storage.saveInteger(buildings.size(),"buildingsCount");
        for (int i=0;i<buildings.size();i++) {
            storage.saveObject(buildings.get(i),"building"+i);
        }
    }

    public static List<Building> getBuildingsFromStorage(LocalDataStore storage) {
        List<Building> buildings = new ArrayList<>();
        int count = storage.getInteger("buildingsCount");
        for (int i=0;i<count;i++) {
            buildings.add((Building) storage.getObject("building"+i,Building.class));
        }
        return buildings;
    }

    public static void deleteBuildingsFromLocalStorage(LocalDataStore storage) {
        int count = storage.getInteger("buildingsCount");
        for (int i=0;i<count;i++) {
            storage.deleteObject("building"+i);
        }
        storage.deleteObject("buildingsCount");
    }
}
