package com.ratco.checkin.Activities;

import android.app.Activity;
import android.os.Bundle;
import android.text.Editable;
import android.text.TextWatcher;
import android.widget.EditText;
import android.widget.GridView;
import android.widget.TextView;

import com.ratco.checkin.Adapters.Rooms_Adapter_Base;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.R;
import com.thingclips.smart.sdk.bean.DeviceBean;

import java.util.ArrayList;
import java.util.List;

/** Debug build only: the screen of the rooms with made-up rooms, to look at the design without a smart home account. */
public class RoomsPreview extends Activity {
    private static Room room(int number, int lock, int ac, int power, int gateway) {
        Room r = new Room(number, number, 0, 1, 1, 1, 1, 1, "", 0, 0, 0, 0, 0, 0, "", 0, 0, 0, "", 0, 0, 0, "", 0, 0, 0, 0, 0, 0, power, 0, 0, ac, gateway, 1, 0, 0, lock,
                0, 0, 0, 0, 0, 0, 0, 0, "", "", 0, 0, 0, 0, 0, 0, 0, 0, 0, "", "", "");
        if (gateway == 1) {
            r.setGATEWAY_B(new DeviceBean());
        }
        return r;
    }

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.rooms);
        List<Room> rooms = new ArrayList<>();
        int[][] kinds = {{1, 1, 1, 1}, {1, 1, 1, 1}, {0, 1, 1, 1}, {0, 0, 0, 0}, {1, 0, 1, 1}, {1, 1, 1, 1}, {0, 0, 0, 0}, {1, 1, 0, 1}, {1, 1, 1, 1}, {0, 0, 1, 1}, {1, 1, 1, 1}, {0, 0, 0, 0}};
        for (int i = 0; i < kinds.length; i++) {
            rooms.add(room(101 + i + (i / 4) * 96, kinds[i][0], kinds[i][1], kinds[i][2], kinds[i][3]));
        }
        try {
            // a suite 301 made of the rooms 301 and 302, with devices of its own
            org.json.JSONObject js = new org.json.JSONObject("{\"id\":7,\"SuiteNumber\":301,\"Rooms\":\"301, 302\",\"Building\":1,\"BuildingId\":1,\"Floor\":3,\"FloorId\":3}");
            Room suite = Room.forSuite(js);
            suite.PowerSwitch = 1;
            suite.lock = 1;
            suite.setGATEWAY_B(new DeviceBean());
            rooms.add(suite);
            for (Room r : rooms) {
                if (r.RoomNumber == 301 || r.RoomNumber == 302) {
                    r.SuiteNumber = 301;
                    r.SuiteStatus = 1;
                }
            }
        } catch (Exception e) {
            throw new RuntimeException(e);
        }
        java.util.Collections.sort(rooms, (a, b) -> a.RoomNumber != b.RoomNumber ? a.RoomNumber - b.RoomNumber : (a.isSuite ? -1 : 1));
        ((TextView) findViewById(R.id.hotelName)).setText(getString(R.string.rooms_title, "Demo Hotel", rooms.size()));
        ((TextView) findViewById(R.id.textView30)).setText(getString(R.string.devices_count, 37));
        Rooms_Adapter_Base adapter = new Rooms_Adapter_Base(rooms, this);
        ((GridView) findViewById(R.id.rooms_recycler)).setAdapter(adapter);
        ((EditText) findViewById(R.id.search_text)).addTextChangedListener(new TextWatcher() {
            public void beforeTextChanged(CharSequence s, int a, int b, int c) {}
            public void onTextChanged(CharSequence s, int a, int b, int c) {}
            public void afterTextChanged(Editable e) {
                adapter.filter(e.toString());
            }
        });
    }

    // the buttons of the layout: only the menu is shown
    public void showMenu(android.view.View anchor) {
        android.widget.PopupMenu menu = new android.widget.PopupMenu(this, anchor);
        menu.inflate(R.menu.rooms_menu);
        menu.show();
    }

    public void refresh(android.view.View v) {
    }
}
