package com.ratco.checkin.Activities;

import android.graphics.PorterDuff;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.view.inputmethod.EditorInfo;
import android.widget.AdapterView;
import android.widget.ArrayAdapter;
import android.widget.BaseAdapter;
import android.widget.EditText;
import android.widget.ImageView;
import android.widget.ListView;
import android.widget.Spinner;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;
import androidx.core.content.ContextCompat;

import com.ratco.checkin.Classes.EventLog;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.MyApp;
import com.ratco.checkin.R;

import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Arrays;
import java.util.Collections;
import java.util.Date;
import java.util.List;
import java.util.Locale;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/** The events kept on the device, with filters: the room, the kind of device, the category, the scenario, the period, the result and a text. */
public class EventsActivity extends AppCompatActivity {

    private static final int LIMIT = 500;
    private final ExecutorService io = Executors.newSingleThreadExecutor();
    private final Handler main = new Handler(Looper.getMainLooper());
    private final SimpleDateFormat clock = new SimpleDateFormat("dd/MM HH:mm:ss", Locale.getDefault());
    private final List<EventLog.Row> rows = new ArrayList<>();
    private BaseAdapter adapter;
    private Spinner room, kind, category, scenario, period, result, keep;
    private EditText text;
    private TextView count;
    private final List<Integer> roomNumbers = new ArrayList<>();
    private boolean ready = false;

    private static final String[] KINDS = {"All devices", "door", "window", "motion", "lock", "power", "ac", "light", "service", "curtain", "connection", "scenario", "command", "system"};
    private static final String[] CATEGORIES = {"All events", "device", "scenario", "command", "system"};
    private static final String[] PERIODS = {"Last hour", "Last 24 hours", "Last 7 days", "All"};
    private static final long[] PERIOD_MS = {60L * 60 * 1000, 24L * 60 * 60 * 1000, 7L * 24 * 60 * 60 * 1000, 0};
    private static final String[] RESULTS = {"Any result", "Failed only"};
    private static final String[] KEEP = {"Keep 7 days", "Keep 14 days", "Keep 30 days"};
    private static final int[] KEEP_DAYS = {7, 14, 30};

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.events);
        room = findViewById(R.id.filterRoom);
        kind = findViewById(R.id.filterKind);
        category = findViewById(R.id.filterCategory);
        scenario = findViewById(R.id.filterScenario);
        period = findViewById(R.id.filterPeriod);
        result = findViewById(R.id.filterResult);
        keep = findViewById(R.id.filterKeep);
        text = findViewById(R.id.filterText);
        count = findViewById(R.id.eventsCount);
        findViewById(R.id.eventsBack).setOnClickListener(v -> finish());
        findViewById(R.id.eventsClear).setOnClickListener(v -> new com.google.android.material.dialog.MaterialAlertDialogBuilder(this)
                .setTitle("Delete all the events?")
                .setMessage("The events kept on this device will be deleted. This cannot be undone.")
                .setNegativeButton("Cancel", null)
                .setPositiveButton("Delete", (d, w) -> EventLog.clear())
                .show());

        List<String> roomNames = new ArrayList<>();
        roomNames.add("All rooms");
        if (MyApp.ROOMS != null) {
            for (Room r : MyApp.ROOMS) {
                roomNumbers.add(r.RoomNumber);
            }
            Collections.sort(roomNumbers);
            for (int n : roomNumbers) {
                roomNames.add("Room " + n);
            }
        }
        setSpinner(room, roomNames);
        setSpinner(kind, Arrays.asList(KINDS));
        setSpinner(category, Arrays.asList(CATEGORIES));
        setSpinner(period, Arrays.asList(PERIODS));
        setSpinner(result, Arrays.asList(RESULTS));
        setSpinner(keep, Arrays.asList(KEEP));
        loadScenarios();
        period.setSelection(1);
        int days = EventLog.keepDays();
        keep.setSelection(days <= 7 ? 0 : (days <= 14 ? 1 : 2));
        int wanted = getIntent().getIntExtra("room", 0);
        if (wanted > 0 && roomNumbers.contains(wanted)) {
            room.setSelection(roomNumbers.indexOf(wanted) + 1);
        }

        ListView list = findViewById(R.id.eventsList);
        adapter = new BaseAdapter() {
            @Override
            public int getCount() {
                return rows.size();
            }

            @Override
            public Object getItem(int position) {
                return rows.get(position);
            }

            @Override
            public long getItemId(int position) {
                return rows.get(position).id;
            }

            @Override
            public View getView(int position, View convertView, ViewGroup parent) {
                if (convertView == null) {
                    convertView = LayoutInflater.from(EventsActivity.this).inflate(R.layout.event_row, parent, false);
                }
                bindRow(convertView, rows.get(position));
                return convertView;
            }
        };
        list.setAdapter(adapter);

        AdapterView.OnItemSelectedListener refresh = new AdapterView.OnItemSelectedListener() {
            @Override
            public void onItemSelected(AdapterView<?> parent, View view, int position, long id) {
                if (parent == keep) {
                    if (EventLog.keepDays() != KEEP_DAYS[position]) {
                        EventLog.setKeepDays(KEEP_DAYS[position]);
                    }
                    return;
                }
                reload();
            }

            @Override
            public void onNothingSelected(AdapterView<?> parent) {
            }
        };
        for (Spinner s : new Spinner[]{room, kind, category, scenario, period, result, keep}) {
            s.setOnItemSelectedListener(refresh);
        }
        text.setOnEditorActionListener((v, actionId, event) -> {
            if (actionId == EditorInfo.IME_ACTION_SEARCH || actionId == EditorInfo.IME_ACTION_DONE) {
                reload();
                return true;
            }
            return false;
        });
        ready = true;
        reload();
    }

    @Override
    protected void onResume() {
        super.onResume();
        EventLog.setListener(() -> main.post(this::reload));
    }

    @Override
    protected void onPause() {
        EventLog.setListener(null);
        super.onPause();
    }

    @Override
    protected void onDestroy() {
        io.shutdownNow();
        super.onDestroy();
    }

    private void setSpinner(Spinner s, List<String> items) {
        ArrayAdapter<String> a = new ArrayAdapter<>(this, R.layout.filter_spinner_item, items);
        a.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item);
        s.setAdapter(a);
    }

    private void loadScenarios() {
        List<String> names = new ArrayList<>();
        names.add("All scenarios");
        names.addAll(Arrays.asList("power", "ac", "presence"));
        io.execute(() -> {
            for (String s : EventLog.scenarios()) {
                if (!names.contains(s)) {
                    names.add(s);
                }
            }
            main.post(() -> setSpinner(scenario, names));
        });
    }

    private EventLog.Filter filter() {
        EventLog.Filter f = new EventLog.Filter();
        int r = room.getSelectedItemPosition();
        if (r > 0 && r - 1 < roomNumbers.size()) {
            f.room = roomNumbers.get(r - 1);
        }
        int k = kind.getSelectedItemPosition();
        if (k > 0) {
            String chosen = KINDS[k];
            if (chosen.equals("scenario") || chosen.equals("command") || chosen.equals("system")) {
                f.category = chosen;
            } else {
                f.kind = chosen;
            }
        }
        int c = category.getSelectedItemPosition();
        if (c > 0) {
            f.category = CATEGORIES[c];
        }
        if (scenario.getSelectedItemPosition() > 0) {
            f.scenario = String.valueOf(scenario.getSelectedItem());
        }
        long p = PERIOD_MS[Math.max(0, period.getSelectedItemPosition())];
        f.since = p == 0 ? 0 : System.currentTimeMillis() - p;
        f.failedOnly = result.getSelectedItemPosition() == 1;
        String t = text.getText().toString().trim();
        f.text = t.isEmpty() ? null : t;
        return f;
    }

    private void reload() {
        if (!ready) {
            return;
        }
        final EventLog.Filter f = filter();
        io.execute(() -> {
            final List<EventLog.Row> found = EventLog.query(f, LIMIT);
            main.post(() -> {
                rows.clear();
                rows.addAll(found);
                adapter.notifyDataSetChanged();
                count.setText(found.size() >= LIMIT ? "Latest " + LIMIT : found.size() + " events");
            });
        });
    }

    private int color(int res) {
        return ContextCompat.getColor(this, res);
    }

    private int iconOf(EventLog.Row r) {
        if (r.category.equals(EventLog.SCENARIO)) {
            return R.drawable.ic_ev_scenario;
        }
        switch (r.kind) {
            case "door":
                return R.drawable.ic_ev_door;
            case "window":
                return R.drawable.ic_ev_window;
            case "motion":
                return R.drawable.ic_ev_motion;
            case "lock":
                return R.drawable.ic_ev_lock;
            case "power":
                return R.drawable.ic_ev_power;
            case "ac":
                return R.drawable.ic_ev_ac;
            case "light":
                return R.drawable.ic_ev_light;
            case "service":
                return R.drawable.ic_ev_service;
            case "curtain":
                return R.drawable.ic_ev_curtain;
            case "connection":
                return R.drawable.ic_ev_wifi;
            default:
                return R.drawable.ic_ev_other;
        }
    }

    private void bindRow(View v, EventLog.Row r) {
        ImageView icon = v.findViewById(R.id.eventRowIcon);
        TextView message = v.findViewById(R.id.eventRowMessage);
        TextView meta = v.findViewById(R.id.eventRowMeta);
        icon.setImageResource(iconOf(r));
        int tint = r.result.equals("failed") ? R.color.ds_urgent : (r.result.equals("ok") ? R.color.ds_ready : R.color.ds_accent_text);
        icon.setColorFilter(color(tint), PorterDuff.Mode.SRC_IN);
        message.setText(r.message);
        StringBuilder m = new StringBuilder(clock.format(new Date(r.time)));
        if (r.room > 0) {
            m.append("  ·  Room ").append(r.room);
        }
        if (!r.scenario.isEmpty()) {
            m.append("  ·  ").append(r.scenario).append(" scenario");
        } else {
            m.append("  ·  ").append(r.category);
        }
        if (!r.device.isEmpty() && !r.device.equals(r.kind)) {
            m.append("  ·  ").append(r.device);
        }
        meta.setText(m.toString());
    }
}
