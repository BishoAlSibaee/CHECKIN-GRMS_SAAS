package com.ratco.checkin.Activities;

import android.app.AlertDialog;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.text.InputType;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.BaseAdapter;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.ListView;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;

import com.android.volley.Request;
import com.android.volley.Response;
import com.ratco.checkin.Api.GrmsRequest;
import com.ratco.checkin.Api.HotelConfig;
import com.ratco.checkin.App;
import com.ratco.checkin.Classes.InstallerRequest;
import com.ratco.checkin.CoreApp;
import com.ratco.checkin.R;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.HashSet;
import java.util.List;
import java.util.Map;
import java.util.Set;

/**
 * The maintenance requests the hotels send to the maintenance team (docs/maintenance.md on the server). An installer of the platform sees the requests of all the
 * hotels he may enter (api/installer/maintenance), without entering one; an employee of the department Installer of a hotel sees the requests of that hotel
 * (api/maintenance/...). The team moves a request through its states, names the technician and adds notes; every change is written on the server with its time.
 * The list is read again every 30 seconds while this screen is open, and a request that was not there before is announced.
 */
public class MaintenanceRequestsActivity extends AppCompatActivity {

    private static final long POLL_MS = 30000;
    private static final String[] STATES = {"under_study", "assigned", "in_progress", "needs_parts", "done", "reopened", "cancelled"};
    private static final String[] STATE_TEXTS = {"Under study", "Technician assigned", "In progress", "Needs spare parts", "Done", "Reopened", "Cancelled"};
    // where a request can go from where it is (the server decides in the end)
    private static final Map<String, String[]> NEXT = new HashMap<>();

    static {
        String[] open = {"under_study", "assigned", "in_progress", "needs_parts", "done", "cancelled"};
        NEXT.put("under_study", open);
        NEXT.put("assigned", open);
        NEXT.put("in_progress", open);
        NEXT.put("needs_parts", open);
        NEXT.put("reopened", open);
        NEXT.put("done", new String[]{"reopened"});
        NEXT.put("cancelled", new String[]{});
    }

    private final boolean platform = App.installerToken != null;
    private final List<JSONObject> requests = new ArrayList<>();
    private final Set<String> known = new HashSet<>();
    private final Handler handler = new Handler(Looper.getMainLooper());
    private BaseAdapter adapter;
    private TextView info;
    private String filter = "open";
    private boolean firstLoad = true;
    private boolean visible = false;

    private final Runnable poll = new Runnable() {
        @Override
        public void run() {
            if (visible) {
                load();
                handler.postDelayed(this, POLL_MS);
            }
        }
    };

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.maintenance_requests);
        info = findViewById(R.id.maintenanceInfo);
        findViewById(R.id.maintenanceBack).setOnClickListener(v -> finish());
        findViewById(R.id.filterOpen).setOnClickListener(v -> setFilter("open"));
        findViewById(R.id.filterDone).setOnClickListener(v -> setFilter("done"));
        findViewById(R.id.filterAll).setOnClickListener(v -> setFilter("all"));
        ListView list = findViewById(R.id.maintenanceList);
        adapter = new BaseAdapter() {
            @Override
            public int getCount() {
                return requests.size();
            }

            @Override
            public Object getItem(int position) {
                return requests.get(position);
            }

            @Override
            public long getItemId(int position) {
                return position;
            }

            @Override
            public View getView(int position, View convertView, ViewGroup parent) {
                View row = convertView != null ? convertView : LayoutInflater.from(MaintenanceRequestsActivity.this).inflate(R.layout.maintenance_row, parent, false);
                JSONObject r = requests.get(position);
                String place = r.isNull("room_number") ? "Whole hotel" : "Room " + r.optInt("room_number");
                String hotel = platform ? r.optString("hotel_name", "") + " - " : "";
                ((TextView) row.findViewById(R.id.maintenanceTitle)).setText("#" + r.optInt("id") + "  " + hotel + place);
                ((TextView) row.findViewById(R.id.maintenanceState)).setText(stateText(r.optString("status")));
                ((TextView) row.findViewById(R.id.maintenanceText)).setText(r.optString("description"));
                String urgent = "urgent".equals(r.optString("priority")) ? "URGENT - " : "";
                String technician = r.isNull("technician") ? "" : " - Technician: " + r.optString("technician");
                ((TextView) row.findViewById(R.id.maintenanceMeta)).setText(urgent + r.optString("category") + " - " + when(r.optString("created_at")) + " - " + r.optString("created_by") + technician);
                return row;
            }
        };
        list.setAdapter(adapter);
        list.setOnItemClickListener((parent, view, position, id) -> openRequest(requests.get(position)));
    }

    @Override
    protected void onResume() {
        super.onResume();
        visible = true;
        handler.removeCallbacks(poll);
        handler.post(poll);
    }

    @Override
    protected void onPause() {
        visible = false;
        handler.removeCallbacks(poll);
        super.onPause();
    }

    private void setFilter(String next) {
        filter = next;
        load();
    }

    // ---- the server: the same work through the door of an installer of the platform or of an employee of a hotel

    private void call(int method, String platformPath, String hotelPath, Map<String, String> params, Response.Listener<String> ok) {
        Response.ErrorListener failed = error -> {
            String text = error.networkResponse != null ? new String(error.networkResponse.data) : String.valueOf(error.getMessage());
            try {
                JSONObject body = new JSONObject(text);
                Object reason = body.opt("error");
                text = reason == null ? text : String.valueOf(reason);
            } catch (Exception ignored) {
            }
            info.setText("Error: " + text);
            Toast.makeText(this, text, Toast.LENGTH_LONG).show();
        };
        if (platform) {
            CoreApp.queue().add(new InstallerRequest(method, platformPath, App.installerToken, params, ok, failed));
        } else {
            CoreApp.queue().add(new GrmsRequest(method, HotelConfig.server(this) + hotelPath, ok, failed) {
                @Override
                protected Map<String, String> getParams() {
                    return params == null ? new HashMap<>() : params;
                }
            });
        }
    }

    private void load() {
        call(Request.Method.GET, "maintenance?status=" + filter, "maintenance/list?status=" + filter, null, response -> {
            try {
                JSONArray list = new JSONObject(response).getJSONArray("requests");
                requests.clear();
                List<String> fresh = new ArrayList<>();
                for (int i = 0; i < list.length(); i++) {
                    JSONObject r = list.getJSONObject(i);
                    requests.add(r);
                    String key = r.optInt("hotel_id") + ":" + r.optInt("id");
                    if (known.add(key) && !firstLoad && "open".equals(filter)) {
                        fresh.add("#" + r.optInt("id") + " " + r.optString("description"));
                    }
                }
                if (!"open".equals(filter)) {
                    // a list of the finished ones does not tell what is new: only the open list is watched
                    known.clear();
                    firstLoad = true;
                } else {
                    firstLoad = false;
                }
                adapter.notifyDataSetChanged();
                info.setText(requests.isEmpty() ? "No requests here." : requests.size() + " request(s) - touch one to work on it");
                if (!fresh.isEmpty()) {
                    Toast.makeText(this, "New maintenance request: " + fresh.get(0) + (fresh.size() > 1 ? " (+" + (fresh.size() - 1) + ")" : ""), Toast.LENGTH_LONG).show();
                }
            } catch (Exception e) {
                info.setText("The answer of the server was not understood.");
            }
        });
    }

    // ---- one request

    private void openRequest(JSONObject summary) {
        int id = summary.optInt("id");
        int hotel = summary.optInt("hotel_id");
        call(Request.Method.GET, "maintenance/" + hotel + "/" + id, "maintenance/show/" + id, null, response -> {
            try {
                showRequest(new JSONObject(response).getJSONObject("request"));
            } catch (Exception e) {
                Toast.makeText(this, "The answer of the server was not understood.", Toast.LENGTH_LONG).show();
            }
        });
    }

    private void showRequest(JSONObject r) throws Exception {
        StringBuilder text = new StringBuilder();
        text.append(r.isNull("room_number") ? "Whole hotel" : "Room " + r.optInt("room_number"));
        text.append("  -  ").append(r.optString("category")).append("  -  ").append(r.optString("priority")).append('\n');
        text.append("Sent by ").append(r.optString("created_by")).append(" on ").append(when(r.optString("created_at"))).append('\n');
        text.append("Status: ").append(stateText(r.optString("status")));
        if (!r.isNull("technician")) {
            text.append("  -  Technician: ").append(r.optString("technician"));
        }
        text.append("\n\n").append(r.optString("description")).append("\n\nHistory\n");
        JSONArray history = r.optJSONArray("history");
        for (int i = 0; history != null && i < history.length(); i++) {
            JSONObject h = history.getJSONObject(i);
            text.append(when(h.optString("at"))).append("  ").append(describe(h));
            if (!h.isNull("note") && !h.optString("note").isEmpty()) {
                text.append(" - ").append(h.optString("note"));
            }
            text.append("  (").append(h.optString("by")).append(")\n");
        }
        if (r.optJSONArray("photos") != null && r.optJSONArray("photos").length() > 0) {
            text.append("\nPhotos: ").append(r.optJSONArray("photos").length()).append(" (see them on the reception screen)");
        }
        String status = r.optString("status");
        String[] next = NEXT.containsKey(status) ? NEXT.get(status) : new String[]{};
        AlertDialog.Builder dialog = new AlertDialog.Builder(this).setTitle("Request #" + r.optInt("id")).setMessage(text.toString())
                .setNegativeButton("Close", null)
                .setNeutralButton("Add a note", (d, which) -> change(r, null, true));
        if (next.length > 0) {
            dialog.setPositiveButton("Change status", (d, which) -> chooseStatus(r, next));
        }
        dialog.show();
    }

    private void chooseStatus(JSONObject r, String[] next) {
        String[] names = new String[next.length];
        for (int i = 0; i < next.length; i++) {
            names[i] = stateText(next[i]);
        }
        new AlertDialog.Builder(this).setTitle("New status").setItems(names, (d, which) -> change(r, next[which], false)).show();
    }

    // a note and, when the request is given to a technician, his name
    private void change(JSONObject r, String status, boolean noteOnly) {
        LinearLayout form = new LinearLayout(this);
        form.setOrientation(LinearLayout.VERTICAL);
        form.setPadding(40, 20, 40, 0);
        EditText technician = new EditText(this);
        technician.setHint("Technician name");
        technician.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_FLAG_CAP_WORDS);
        technician.setText(r.isNull("technician") ? "" : r.optString("technician"));
        EditText note = new EditText(this);
        note.setHint(noteOnly ? "Note" : "Note (optional)");
        note.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_FLAG_MULTI_LINE);
        if ("assigned".equals(status)) {
            form.addView(technician);
        }
        form.addView(note);
        new AlertDialog.Builder(this).setTitle(noteOnly ? "Add a note" : stateText(status)).setView(form)
                .setNegativeButton("Cancel", null)
                .setPositiveButton("Save", (d, which) -> {
                    Map<String, String> params = new HashMap<>();
                    if (status != null) {
                        params.put("status", status);
                    }
                    if ("assigned".equals(status)) {
                        params.put("technician", technician.getText().toString().trim());
                    }
                    if (!note.getText().toString().trim().isEmpty()) {
                        params.put("note", note.getText().toString().trim());
                    }
                    send(r, params);
                }).show();
    }

    private void send(JSONObject r, Map<String, String> params) {
        int id = r.optInt("id");
        Map<String, String> body = new HashMap<>(params);
        body.put("id", String.valueOf(id));   // the door of a hotel names the request in the body; the door of the platform names it in the path
        call(Request.Method.POST, "maintenance/" + r.optInt("hotel_id") + "/" + id, "maintenance/update", platform ? params : body, response -> {
            Toast.makeText(this, "Saved", Toast.LENGTH_SHORT).show();
            load();
        });
    }

    // ---- words

    private static String stateText(String status) {
        for (int i = 0; i < STATES.length; i++) {
            if (STATES[i].equals(status)) {
                return STATE_TEXTS[i];
            }
        }
        return status;
    }

    private static String describe(JSONObject h) {
        switch (h.optString("kind")) {
            case "created":
                return "Request sent";
            case "status":
                return "Status: " + stateText(h.optString("from")) + " -> " + stateText(h.optString("to"));
            case "technician":
                return "Technician: " + (h.isNull("to") ? "none" : h.optString("to"));
            case "priority":
                return "Priority: " + h.optString("from") + " -> " + h.optString("to");
            case "photo":
                return "Photo added";
            default:
                return "Note";
        }
    }

    // 2026-11-10T14:20:00+03:00 -> 2026-11-10 14:20
    private static String when(String iso) {
        return iso == null || iso.length() < 16 ? "" : iso.substring(0, 16).replace('T', ' ');
    }
}
