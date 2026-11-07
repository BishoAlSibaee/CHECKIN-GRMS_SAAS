package com.ratco.checkin.Activities;

import android.app.AlertDialog;
import android.graphics.drawable.GradientDrawable;
import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.BaseAdapter;
import android.widget.ListView;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;
import androidx.core.content.ContextCompat;

import com.google.firebase.database.DataSnapshot;
import com.google.firebase.database.DatabaseError;
import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.FirebaseDatabase;
import com.google.firebase.database.ServerValue;
import com.google.firebase.database.ValueEventListener;
import com.ratco.checkin.App;
import com.ratco.checkin.CoreApp;
import com.ratco.checkin.R;

import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Date;
import java.util.HashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;

/**
 * The control devices of the hotel: whether each one is running, what it says is wrong, and the commands that can be sent to it (they are done in a few seconds
 * by the device itself: ServerDevices/<name>/command, answered in commandResult).
 */
public class ControllersActivity extends AppCompatActivity {

    private static final class Controller {
        String name;
        long working;
        boolean listenersWorking = true;
        String error = "";
        String result = "";
    }

    private static final String[][] COMMANDS = {
            {"run_test", "Run the test of the events now", "0"},
            {"reregister_listeners", "Register the listeners again", "0"},
            {"renew_login", "Renew the smart home login", "0"},
            {"reload_devices", "Load the devices again", "1"},
            {"restart_app", "Restart the app", "1"},
    };

    private final List<Controller> controllers = new ArrayList<>();
    private DatabaseReference servers;
    private ValueEventListener listener;
    private BaseAdapter adapter;
    private long serverOffset = 0;
    private final SimpleDateFormat clock = new SimpleDateFormat("dd/MM HH:mm:ss", Locale.getDefault());

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.controllers);
        findViewById(R.id.controllersBack).setOnClickListener(v -> finish());
        ListView list = findViewById(R.id.controllersList);
        adapter = new BaseAdapter() {
            @Override
            public int getCount() {
                return controllers.size();
            }

            @Override
            public Object getItem(int position) {
                return controllers.get(position);
            }

            @Override
            public long getItemId(int position) {
                return position;
            }

            @Override
            public View getView(int position, View convertView, ViewGroup parent) {
                if (convertView == null) {
                    convertView = LayoutInflater.from(ControllersActivity.this).inflate(R.layout.controller_row, parent, false);
                }
                bind(convertView, controllers.get(position));
                return convertView;
            }
        };
        list.setAdapter(adapter);
        list.setOnItemClickListener((parent, view, position, id) -> chooseCommand(controllers.get(position)));

        FirebaseDatabase db = FirebaseDatabase.getInstance();
        db.getReference(".info/serverTimeOffset").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(DataSnapshot snapshot) {
                Long o = snapshot.getValue(Long.class);
                serverOffset = o == null ? 0 : o;
            }

            @Override
            public void onCancelled(DatabaseError error) {
            }
        });
        servers = db.getReference(App.THE_PROJECT.projectName + "/ServerDevices");
        listener = new ValueEventListener() {
            @Override
            public void onDataChange(DataSnapshot snapshot) {
                controllers.clear();
                for (DataSnapshot c : snapshot.getChildren()) {
                    Controller x = new Controller();
                    x.name = c.getKey();
                    Long w = c.child("working").getValue(Long.class);
                    x.working = w == null ? 0 : w;
                    x.listenersWorking = !Long.valueOf(0).equals(c.child("listenersWorking").getValue(Long.class));
                    String e = c.child("lastError").child("message").getValue(String.class);
                    x.error = e == null ? "" : e;
                    String type = c.child("commandResult").child("type").getValue(String.class);
                    String message = c.child("commandResult").child("message").getValue(String.class);
                    Long doneAt = c.child("commandResult").child("doneAt").getValue(Long.class);
                    if (type != null && message != null) {
                        x.result = "Last command: " + type + " - " + message + (doneAt == null ? "" : " (" + clock.format(new Date(doneAt)) + ")");
                    }
                    controllers.add(x);
                }
                adapter.notifyDataSetChanged();
            }

            @Override
            public void onCancelled(DatabaseError error) {
                Toast.makeText(ControllersActivity.this, error.getMessage(), Toast.LENGTH_LONG).show();
            }
        };
        servers.addValueEventListener(listener);
    }

    @Override
    protected void onDestroy() {
        if (servers != null && listener != null) {
            servers.removeEventListener(listener);
        }
        super.onDestroy();
    }

    private boolean running(Controller c) {
        return c.working > 0 && (System.currentTimeMillis() + serverOffset) - c.working < 2 * 60 * 1000L;
    }

    private void bind(View v, Controller c) {
        ((TextView) v.findViewById(R.id.controllerName)).setText(c.name);
        TextView state = v.findViewById(R.id.controllerState);
        int color;
        String text;
        if (!running(c)) {
            text = "Not running";
            color = R.color.ds_urgent;
        } else if (!c.error.isEmpty() || !c.listenersWorking) {
            text = "Running, with a problem";
            color = R.color.ds_progress;
        } else {
            text = "Running";
            color = R.color.ds_ready;
        }
        state.setText(text);
        GradientDrawable bg = new GradientDrawable();
        bg.setCornerRadius(40);
        bg.setColor(ContextCompat.getColor(this, color));
        state.setBackground(bg);
        state.setPadding(24, 8, 24, 8);
        StringBuilder detail = new StringBuilder();
        if (c.working > 0) {
            detail.append("Last signal: ").append(clock.format(new Date(c.working - serverOffset)));
        }
        if (!c.listenersWorking) {
            detail.append("\nThe devices of the rooms are not connected");
        }
        if (!c.error.isEmpty()) {
            detail.append("\nProblem: ").append(c.error);
        }
        if (!c.result.isEmpty()) {
            detail.append("\n").append(c.result);
        }
        ((TextView) v.findViewById(R.id.controllerDetail)).setText(detail.toString());
    }

    private void chooseCommand(Controller c) {
        String[] labels = new String[COMMANDS.length];
        for (int i = 0; i < COMMANDS.length; i++) {
            labels[i] = COMMANDS[i][1];
        }
        new AlertDialog.Builder(this).setTitle(c.name).setItems(labels, (dialog, which) -> {
            String[] cmd = COMMANDS[which];
            if (cmd[2].equals("1")) {
                new AlertDialog.Builder(this).setTitle(cmd[1] + "?").setPositiveButton("Yes", (d, w) -> send(c, cmd[0])).setNegativeButton("Cancel", null).show();
            } else {
                send(c, cmd[0]);
            }
        }).show();
    }

    private void send(Controller c, String type) {
        Map<String, Object> command = new HashMap<>();
        command.put("type", type);
        command.put("at", ServerValue.TIMESTAMP);
        command.put("by", "installer:" + (CoreApp.My_USER != null ? CoreApp.My_USER.name : ""));
        servers.child(c.name).child("command").setValue(command).addOnFailureListener(e -> Toast.makeText(this, e.getMessage(), Toast.LENGTH_LONG).show());
        Toast.makeText(this, "Sent", Toast.LENGTH_SHORT).show();
    }
}
