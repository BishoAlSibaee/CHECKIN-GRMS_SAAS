package com.ratco.checkin.Activities;

import android.graphics.PorterDuff;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.BaseAdapter;
import android.widget.ImageView;
import android.widget.ListView;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;
import androidx.core.content.ContextCompat;

import com.ratco.checkin.Classes.Devices.CheckinDevice;
import com.ratco.checkin.Classes.EventLog;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.MyApp;
import com.ratco.checkin.R;

import java.util.ArrayList;
import java.util.List;
import java.util.Map;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/** What needs a visit: the devices that are offline now, the batteries that are low, and what failed in the last day. */
public class MaintenanceActivity extends AppCompatActivity {

    private static final class Item {
        final String title;
        final String detail;
        final int icon;
        final int state; // -1 header, 0 info, 2 warning, 3 bad

        Item(String title, String detail, int icon, int state) {
            this.title = title;
            this.detail = detail;
            this.icon = icon;
            this.state = state;
        }
    }

    private final List<Item> items = new ArrayList<>();
    private final Handler main = new Handler(Looper.getMainLooper());
    private final ExecutorService io = Executors.newSingleThreadExecutor();
    private BaseAdapter adapter;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.maintenance);
        findViewById(R.id.maintBack).setOnClickListener(v -> finish());
        findViewById(R.id.maintRefresh).setOnClickListener(v -> load());
        ListView list = findViewById(R.id.maintList);
        adapter = new BaseAdapter() {
            @Override
            public int getCount() {
                return items.size();
            }

            @Override
            public Object getItem(int position) {
                return items.get(position);
            }

            @Override
            public long getItemId(int position) {
                return position;
            }

            @Override
            public View getView(int position, View convertView, ViewGroup parent) {
                if (convertView == null) {
                    convertView = LayoutInflater.from(MaintenanceActivity.this).inflate(R.layout.event_row, parent, false);
                }
                Item it = items.get(position);
                ImageView icon = convertView.findViewById(R.id.eventRowIcon);
                TextView title = convertView.findViewById(R.id.eventRowMessage);
                TextView detail = convertView.findViewById(R.id.eventRowMeta);
                title.setText(it.title);
                detail.setText(it.detail);
                detail.setVisibility(it.detail.isEmpty() ? View.GONE : View.VISIBLE);
                if (it.state == -1) {
                    icon.setVisibility(View.GONE);
                    title.setTextSize(15);
                    title.setTypeface(null, android.graphics.Typeface.BOLD);
                } else {
                    icon.setVisibility(View.VISIBLE);
                    title.setTextSize(14);
                    title.setTypeface(null, android.graphics.Typeface.NORMAL);
                    icon.setImageResource(it.icon);
                    icon.setColorFilter(ContextCompat.getColor(MaintenanceActivity.this, it.state == 3 ? R.color.ds_urgent : (it.state == 2 ? R.color.ds_progress : R.color.ds_accent_text)), PorterDuff.Mode.SRC_IN);
                }
                return convertView;
            }
        };
        list.setAdapter(adapter);
        load();
    }

    @Override
    protected void onDestroy() {
        io.shutdownNow();
        super.onDestroy();
    }

    private String ago(long time) {
        long m = (System.currentTimeMillis() - time) / 60000;
        if (m < 1) {
            return "just now";
        }
        if (m < 60) {
            return m + " min ago";
        }
        if (m < 24 * 60) {
            return (m / 60) + " h ago";
        }
        return (m / (24 * 60)) + " days ago";
    }

    private void load() {
        // the devices are read on this thread (they are in memory); the log is read on another
        final List<Item> offline = new ArrayList<>();
        final List<String> offlineNames = new ArrayList<>();
        final List<Integer> offlineRooms = new ArrayList<>();
        if (MyApp.ROOMS != null) {
            for (Room r : new ArrayList<>(MyApp.ROOMS)) {
                for (CheckinDevice cd : r.getMyDevices()) {
                    if (!cd.device.getIsOnline()) {
                        offlineNames.add(cd.device.name);
                        offlineRooms.add(r.RoomNumber);
                    }
                }
            }
        }
        io.execute(() -> {
            Map<String, Long> since = EventLog.lastOffline();
            List<Item> list = new ArrayList<>();
            list.add(new Item("Devices offline now (" + offlineNames.size() + ")", "", 0, -1));
            if (offlineNames.isEmpty()) {
                list.add(new Item("All the devices are online", "", R.drawable.ic_ev_wifi, 0));
            }
            for (int i = 0; i < offlineNames.size(); i++) {
                Long t = since.get(offlineNames.get(i));
                list.add(new Item("Room " + offlineRooms.get(i) + " · " + offlineNames.get(i), t == null ? "offline (since before the log started)" : "offline since " + ago(t), R.drawable.ic_ev_wifi, 3));
            }
            List<EventLog.Row> batteries = EventLog.lowBatteries(System.currentTimeMillis() - 7L * 24 * 60 * 60 * 1000);
            list.add(new Item("Low batteries, last 7 days (" + batteries.size() + ")", "", 0, -1));
            if (batteries.isEmpty()) {
                list.add(new Item("No low battery was reported", "", R.drawable.ic_ev_other, 0));
            }
            for (EventLog.Row b : batteries) {
                list.add(new Item("Room " + b.room + " · " + b.message, "reported " + ago(b.time), R.drawable.ic_ev_other, 2));
            }
            EventLog.Filter f = new EventLog.Filter();
            f.failedOnly = true;
            f.since = System.currentTimeMillis() - 24L * 60 * 60 * 1000;
            List<EventLog.Row> failed = EventLog.query(f, 30);
            list.add(new Item("Failures, last 24 hours (" + failed.size() + ")", "", 0, -1));
            if (failed.isEmpty()) {
                list.add(new Item("Nothing failed", "", R.drawable.ic_ev_scenario, 0));
            }
            for (EventLog.Row r : failed) {
                list.add(new Item(r.message, (r.room > 0 ? "Room " + r.room + " · " : "") + (r.scenario.isEmpty() ? r.category : r.scenario + " scenario") + " · " + ago(r.time), R.drawable.ic_ev_scenario, 3));
            }
            main.post(() -> {
                items.clear();
                items.addAll(list);
                adapter.notifyDataSetChanged();
            });
        });
    }
}
