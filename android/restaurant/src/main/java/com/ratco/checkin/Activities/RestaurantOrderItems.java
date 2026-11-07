package com.ratco.checkin.Activities;

import android.content.Intent;
import com.ratco.checkin.Api.GrmsRequest;
import android.app.Activity;
import android.os.Bundle;
import android.util.Log;
import android.view.View;
import android.widget.GridView;
import android.widget.ImageView;
import android.widget.ListView;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;

import com.android.volley.AuthFailureError;
import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.Response;
import com.android.volley.VolleyError;
import com.android.volley.toolbox.StringRequest;
import com.android.volley.toolbox.Volley;
import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.FirebaseDatabase;
import com.ratco.checkin.Adapters.Order_Items_Adapter;
import com.ratco.checkin.Classes.OrderItem;
import com.ratco.checkin.Classes.restaurant_order_unit;
import com.ratco.checkin.Dialogs.LoadingDialog;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.MyApp;
import com.squareup.picasso.Picasso;
import com.ratco.checkin.R;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.text.MessageFormat;
import java.util.ArrayList;
import java.util.Calendar;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.TimeZone;

public class RestaurantOrderItems extends AppCompatActivity {

    final private String contentType = "application/json";
    static List<OrderItem> list = new ArrayList<OrderItem>();
    static Activity act;
    static ListView items;
    private static GridView ITEMS;
    Order_Items_Adapter adapter;
    static int orderNumber;
    int RoomId;
    private double TOTAL;
    private long DATETIME;
    private int RESERVATION;
    private int room;
    static restaurant_order_unit ORDER ;
    static RequestQueue Q ;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        if (MyApp.My_USER == null || MyApp.MyProject == null) {
            // the system killed the app in the background: the login screen logs the saved employee in again
            startActivity(new Intent(this, LogIn.class));
            finish();
            return;
        }
        setContentView(R.layout.activity_restaurant_order_items);
        setActivity();
        for (int i = 0; i < RestaurantOrders.Rooms.size(); i++) {
            if (RestaurantOrders.Rooms.get(i).RoomNumber == room) {
                RoomId = i;
            }
        }
        getorderItems();
    }

    void setActivity() {
        act = this;
        Q = MyApp.queue();
        TextView facilityName = findViewById(R.id.facility_Name2);
        facilityName.setText(RestaurantOrders.THE_FACILITY.Name);
        ImageView facilityImage = findViewById(R.id.facility_image2);
        TextView mainText = findViewById(R.id.mainText3);
        ORDER = RestaurantOrders.SELECTED_ORDER;
        TextView total = findViewById(R.id.orderTotal);
        TextView dateTime = findViewById(R.id.dateTime);
        TextView reservation = findViewById(R.id.textView12);
        items = findViewById(R.id.orderItems);
        ITEMS = findViewById(R.id.itemsGrid);
        TextView rorS = findViewById(R.id.roomOrSuite);
        Bundle b = getIntent().getExtras();
        if (b != null) {
            room = b.getInt("room");
        }
        mainText.setText(getString(R.string.restaurant_order_title, ORDER.id, String.valueOf(room)));
        Picasso.get().load(RestaurantOrders.THE_FACILITY.photo).into(facilityImage);
        total.setText(String.valueOf(ORDER.total));
        dateTime.setText(convertMillisToTime(ORDER.dateTime));
        reservation.setText(String.valueOf(ORDER.Reservation));
        int RORS = ORDER.RorS;
        if (RORS == 1) {
            rorS.setText(R.string.kind_room);
        } else {
            rorS.setText(R.string.kind_suite);
        }
        Log.d("restOrder",ORDER.id+" "+ORDER.room+" "+ORDER.total);
    }

    public static void getorderItems() {
        list.clear();
        LoadingDialog loadingDialog = new LoadingDialog(act);
        String url = MyApp.MyProject.Url + "facilitys/getRestOrderItems";
        StringRequest re = new GrmsRequest(Request.Method.POST,url, new Response.Listener<String>() {
            @Override
            public void onResponse(String response) {
                Log.d("itemsResp",response);
                loadingDialog.close();
                list.clear();
                try {
                    JSONObject result = new JSONObject(response);
                    if (result.getString("result").equals("success")) {
                        JSONArray arr = new JSONArray(result.getString("items"));
                        for (int i = 0; i < arr.length(); i++) {
                            JSONObject row = arr.getJSONObject(i);
                            int id = row.getInt("id");
                            int orderNumber = row.getInt("restaurantorder_id");
                            int room = row.getInt("room");
                            int itemNo = row.getInt("itemNo");
                            String name = row.getString("name");
                            int quantity = row.getInt("quantity");
                            double price = row.getLong("price");
                            double total = row.getDouble("total");
                            String descr = row.getString("desc");
                            String notes = row.getString("notes");
                            OrderItem item = new OrderItem(id, orderNumber, room, itemNo, name, descr, quantity, price, total, notes);
                            list.add(item);
                        }
                        Order_Items_Adapter adapter = new Order_Items_Adapter(list, act);
                        ITEMS.setAdapter(adapter);
                    }
                    else {
                        new MessageDialog(result.getString("error"),"error",act);
                    }
                } catch (JSONException e) {
                    new MessageDialog(e.getMessage(),"error",act);
                }
            }
        }, new Response.ErrorListener() {
            @Override
            public void onErrorResponse(VolleyError error) {
                Log.d("itemsResp",error.toString());
                loadingDialog.close();
                new MessageDialog(error.toString(),"error",act);
            }
        }) {
            @Override
            protected Map<String, String> getParams() throws AuthFailureError {
                Map<String, String> params = new HashMap<>();
                params.put("order_id", String.valueOf(ORDER.id));
                return params;
            }
        };
        Q.add(re);
    }

    public void maeOrderDone(View view) {
        LoadingDialog loadingDialog = new LoadingDialog(act);
        String url = MyApp.MyProject.Url + "facilitys/finishRestOrder";
        StringRequest request = new GrmsRequest(Request.Method.POST,url, new Response.Listener<String>() {
            @Override
            public void onResponse(String response) {
                Log.d("doneResp",response);
                loadingDialog.close();
                try {
                    JSONObject result = new JSONObject(response);
                    Log.d("doneResp",RestaurantOrders.SELECTED_ROOM.getFireRoom().toString());
                    if (result.getString("result").equals("success")) {
                        act.finish();
                    }
                    else {
                        new MessageDialog(result.getString("error"),"error",act);
                    }
                } catch (JSONException e) {
                    new MessageDialog(e.getMessage(),"error",act);
                }
            }
        }, new Response.ErrorListener() {
            @Override
            public void onErrorResponse(VolleyError error) {
                Log.d("doneResp",error.toString());
                loadingDialog.close();
                new MessageDialog(error.toString(),"error",act);
            }
        }) {
            @Override
            protected Map<String, String> getParams() throws AuthFailureError {
                Map<String, String> params = new HashMap<String, String>();
                params.put("order_id", String.valueOf(ORDER.id));
                return params;
            }
        };

        Q.add(request);
    }

    // the order is taken back (the guest asked, or it can not be served): the server cancels it and voids its charge
    public void cancelOrder(View view) {
        new android.app.AlertDialog.Builder(act)
                .setMessage(R.string.cancel_order_confirm)
                .setNegativeButton(android.R.string.cancel, null)
                .setPositiveButton(R.string.cancel_order_yes, (dialog, which) -> sendCancel())
                .show();
    }

    private void sendCancel() {
        LoadingDialog loadingDialog = new LoadingDialog(act);
        String url = MyApp.MyProject.Url + "facilitys/cancelRestOrder";
        StringRequest request = new GrmsRequest(Request.Method.POST, url, response -> {
            loadingDialog.close();
            try {
                JSONObject result = new JSONObject(response);
                if (result.getString("result").equals("success")) {
                    act.finish();
                } else {
                    new MessageDialog(result.getString("error"), "error", act);
                }
            } catch (JSONException e) {
                new MessageDialog(e.getMessage(), "error", act);
            }
        }, error -> {
            loadingDialog.close();
            new MessageDialog(error.toString(), "error", act);
        }) {
            @Override
            protected Map<String, String> getParams() throws AuthFailureError {
                Map<String, String> params = new HashMap<String, String>();
                params.put("order_id", String.valueOf(ORDER.id));
                return params;
            }
        };
        Q.add(request);
    }

    //-------------------------------------------------------------------------
    //Send Cloud Message

    @Override
    public void onResume() {
        super.onResume();
        // put your code here...
        getorderItems();
    }

    String convertMillisToTime(long millies) {
        return new java.text.SimpleDateFormat("dd/MM/yyyy HH:mm", java.util.Locale.ENGLISH).format(new java.util.Date(millies));
    }
}
