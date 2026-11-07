package com.ratco.checkin.Activities;

import android.app.Activity;
import android.os.Bundle;
import android.view.View;
import android.widget.ArrayAdapter;
import android.widget.Spinner;
import android.widget.TextView;

import com.ratco.checkin.R;

/** Debug build only: the screen that manages a room with made-up values, to look at the design without a smart home account. */
public class RoomManagerPreview extends Activity {
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.room_manager);
        ((TextView) findViewById(R.id.roomManager_caption)).setText("Manage Suite 301 - Home : Demo Hotel");
        int[] ids = {R.id.room_Lock, R.id.room_Power, R.id.room_Gateway, R.id.room_AC, R.id.room_Service, R.id.room_Curtain, R.id.room_Doorsensor, R.id.room_Motion,
                R.id.room_Switch1, R.id.room_Switch2, R.id.room_Switch3, R.id.room_Switch4, R.id.room_Switch5, R.id.room_Switch6, R.id.room_Switch7, R.id.room_Switch8};
        for (int i = 0; i < ids.length; i++) {
            TextView t = findViewById(ids[i]);
            boolean yes = i % 3 != 1;
            t.setText(getString(yes ? R.string.yes : R.string.no));
            t.setTextColor(yes ? 0xFF00936B : 0xFFD93636);
        }
        String[] names = {"Suite301Power", "Suite301ZGatway", "Suite301ServiceSwitch", "Suite301Switch1"};
        ((Spinner) findViewById(R.id.deviceNames_spinner)).setAdapter(new ArrayAdapter<>(this, R.layout.spinners_item, names));
        ((Spinner) findViewById(R.id.deviceNames_spinnerZbee)).setAdapter(new ArrayAdapter<>(this, R.layout.spinners_item, names));
        ((TextView) findViewById(R.id.theFoundDevice)).setText("Smart plug 4F2A");
        int[][] heads = {{R.id.textView36, R.id.wifiLayout}, {R.id.textView37, R.id.zigbeeLayout}, {R.id.textView2, R.id.locksLayout}};
        for (int[] h : heads) {
            findViewById(h[0]).setOnClickListener(v -> {
                View body = findViewById(h[1]);
                body.setVisibility(body.getVisibility() == View.VISIBLE ? View.GONE : View.VISIBLE);
            });
        }
    }
}
