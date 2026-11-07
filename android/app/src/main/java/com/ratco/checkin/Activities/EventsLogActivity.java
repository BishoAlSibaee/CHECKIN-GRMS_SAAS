package com.ratco.checkin.Activities;

import android.os.Bundle;
import android.text.Editable;
import android.text.TextWatcher;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.BaseAdapter;
import android.widget.EditText;
import android.widget.ListView;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;

import com.ratco.checkin.Classes.DeviceEvents;
import com.ratco.checkin.R;

import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Date;
import java.util.List;
import java.util.Locale;

/**
 * The log of the events of this session: every change of every device that was seen (what a scenario did, when). It is in the memory only and is emptied
 * when the session ends. It can be limited to the devices of one room (the name starts with the number of the room) and to the words that are typed.
 */
public class EventsLogActivity extends AppCompatActivity {
    private final SimpleDateFormat clock = new SimpleDateFormat("HH:mm:ss", Locale.US);
    private List<DeviceEvents.Event> shown = new ArrayList<>();
    private String prefix = "";
    private EditText filter;
    private BaseAdapter adapter;
    private final DeviceEvents.Listener listener = this::refresh;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.events_log);
        prefix = getIntent().getStringExtra("prefix") == null ? "" : getIntent().getStringExtra("prefix");
        if (!prefix.isEmpty()) {
            ((TextView) findViewById(R.id.eventsTitle)).setText(getString(R.string.events_title) + " - " + prefix);
        }
        filter = findViewById(R.id.eventsFilter);
        filter.addTextChangedListener(new TextWatcher() {
            @Override
            public void beforeTextChanged(CharSequence s, int start, int count, int after) {
            }

            @Override
            public void onTextChanged(CharSequence s, int start, int before, int count) {
                refresh();
            }

            @Override
            public void afterTextChanged(Editable s) {
            }
        });
        findViewById(R.id.eventsBack).setOnClickListener(v -> finish());
        findViewById(R.id.eventsClear).setOnClickListener(v -> DeviceEvents.clearLog());
        ListView list = findViewById(R.id.eventsList);
        adapter = new BaseAdapter() {
            @Override
            public int getCount() {
                return shown.size();
            }

            @Override
            public Object getItem(int position) {
                return shown.get(position);
            }

            @Override
            public long getItemId(int position) {
                return position;
            }

            @Override
            public View getView(int position, View convertView, ViewGroup parent) {
                View row = convertView != null ? convertView : LayoutInflater.from(EventsLogActivity.this).inflate(R.layout.events_log_row, parent, false);
                DeviceEvents.Event e = shown.get(position);
                ((TextView) row.findViewById(R.id.eventTime)).setText(clock.format(new Date(e.time)));
                ((TextView) row.findViewById(R.id.eventDevice)).setText(e.device);
                ((TextView) row.findViewById(R.id.eventText)).setText(e.text);
                return row;
            }
        };
        list.setAdapter(adapter);
        refresh();
    }

    private void refresh() {
        shown = DeviceEvents.events(prefix, filter.getText().toString());
        adapter.notifyDataSetChanged();
        ((TextView) findViewById(R.id.eventsCount)).setText(String.valueOf(shown.size()));
        findViewById(R.id.eventsEmpty).setVisibility(shown.isEmpty() ? View.VISIBLE : View.GONE);
    }

    @Override
    protected void onStart() {
        super.onStart();
        DeviceEvents.subscribeScreen(listener);
        refresh();
    }

    @Override
    protected void onStop() {
        DeviceEvents.unsubscribeScreen(listener);
        super.onStop();
    }
}
