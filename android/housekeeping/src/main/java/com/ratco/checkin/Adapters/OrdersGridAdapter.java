package com.ratco.checkin.Adapters;

import android.content.res.ColorStateList;
import com.ratco.checkin.Classes.RoomColors;
import android.annotation.SuppressLint;
import android.content.Context;
import android.graphics.Color;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.LinearLayout;
import android.widget.Toast;
import androidx.annotation.NonNull;
import com.google.firebase.database.DataSnapshot;
import com.google.firebase.database.DatabaseError;
import com.google.firebase.database.ValueEventListener;
import com.ratco.checkin.Classes.ROOM;
import com.ratco.checkin.Classes.cleanOrder;
import com.ratco.checkin.MyApp;
import com.ratco.checkin.R;
import java.util.Calendar;
import java.util.List;

public class OrdersGridAdapter extends OrdersAdapter {
    public OrdersGridAdapter(List<cleanOrder> list) {
        super(list);
    }

    @NonNull
    @Override
    public OrdersGridAdapter.Holder onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.order_unit_2,null);
        return new OrdersGridAdapter.Holder(v);
    }

    @Override
    public void onBindViewHolder(@NonNull OrdersGridAdapter.Holder holder, @SuppressLint("RecyclerView") int position) {
        ROOM RR = searchRoomByNumber(Integer.parseInt(list.get(position).roomNumber), MyApp.Rooms);
        Context co = holder.itemView.getContext();
        if (list.get(position).room != null) {
            // the status of the room is the color of its number block
            holder.room.setBackgroundTintList(ColorStateList.valueOf(RoomColors.status(co, RR.roomStatus)));
            holder.room.setTextColor(Color.WHITE);
            RR.getFireRoom().child("SuiteStatus").addListenerForSingleValueEvent(new ValueEventListener() {
                @Override
                public void onDataChange(@NonNull DataSnapshot dataSnapshot) {
                    if (dataSnapshot.getValue() != null) {
                        if (dataSnapshot.getValue().toString().equals("2")) {
                            holder.SuitStatus.setVisibility(View.VISIBLE);
                            holder.SuitStatus.setText("S");
                            holder.SuitStatus.setTextColor(co.getColor(R.color.ds_text));
                        }
                    }
                }
                @Override
                public void onCancelled(@NonNull DatabaseError databaseError) {

                }
            });
        }
        Calendar c = Calendar.getInstance();
        c.setTimeInMillis(list.get(position).date);
        int month = c.get(Calendar.MONTH) + 1;
        String DATE = String.format(java.util.Locale.ENGLISH, "%02d/%02d/%d %02d:%02d", c.get(Calendar.DAY_OF_MONTH), month, c.get(Calendar.YEAR), c.get(Calendar.HOUR_OF_DAY), c.get(Calendar.MINUTE));
        holder.date.setText(DATE);
        if (list.get(position).dep.equals("RoomService")) {
            holder.dep.setText(list.get(position).roomServiceText);
        }
        else {
            holder.dep.setText(list.get(position).dep);
        }
        switch (list.get(position).dep) {
            case "Cleanup":
                holder.img.setImageResource(R.drawable.cleanup_btn);
                break;
            case "Laundry":
                holder.img.setImageResource(R.drawable.laundry_btn);
                break;
            case "RoomService":
                holder.img.setImageResource(R.drawable.roomservice);
                break;
            case "SOS" :
                holder.img.setImageResource(R.drawable.sos_btn);
                break;
            case "MiniBar" :
                holder.img.setImageResource(R.drawable.minibar);
                break;
        }
        holder.room.setText(list.get(position).roomNumber);
        holder.itemView.setOnLongClickListener(v -> {
            if (RR == null) {
                Toast.makeText(co,co.getString(R.string.room_not_found),Toast.LENGTH_SHORT).show();
            }
            else {
                try {
                    createConfirmOrderDialog(co, RR, holder.dep, holder.date, list.get(position).dep, list.get(position).date);
                }
                catch (Exception e) {
                    Toast.makeText(co,e.getMessage(),Toast.LENGTH_SHORT).show();
                }
            }
            return false;
        });
        holder.itemView.setOnClickListener(v -> holder.itemView.performLongClick());
        holder.itemView.setLayoutParams(new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT));
    }
}
