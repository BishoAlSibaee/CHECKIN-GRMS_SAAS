package com.ratco.checkin.Adapters;

import android.app.Activity;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.ratco.checkin.Activities.IRManagerActivity;
import com.ratco.checkin.Classes.IRManager;
import com.ratco.checkin.Classes.IndexKey;
import com.ratco.checkin.R;
import java.util.List;

public class IndexKeysAdapter extends RecyclerView.Adapter<IndexKeysAdapter.ViewHolder> {

    List<IndexKey> keys;
    String token ;
    IRManager manager;

    public IndexKeysAdapter(List<IndexKey> keys,IRManager manager,String token) {
        this.keys = keys;
        this.token = token;
        this.manager = manager;
    }

    @NonNull
    @Override
    public ViewHolder onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.ir_index_key_unit,parent,false);
        return new ViewHolder(v);
    }

    @Override
    public void onBindViewHolder(@NonNull ViewHolder holder, int position) {
        IndexKey key = keys.get(position);
        //holder.code.setText(key.code);
        holder.key.setText(key.key);
        holder.key_id.setText(String.valueOf(key.key_id));
        holder.itemView.setOnClickListener(v->{
            Activity act = (Activity) holder.itemView.getContext();
            IRManagerActivity a = (IRManagerActivity) act;
            //manager.sendSingleCommand(RoomManager.IR,a.selectedCategory,a.selectedIndex.getIndex(),token,holder.itemView.getContext());
        });
    }

    @Override
    public int getItemCount() {
        return keys.size();
    }

    public static class ViewHolder extends RecyclerView.ViewHolder {
        TextView key,code,key_id;
        public ViewHolder(@NonNull View itemView) {
            super(itemView);
            key = itemView.findViewById(R.id.textView85);
            code = itemView.findViewById(R.id.textView86);
            key_id = itemView.findViewById(R.id.textView87);
        }
    }
}
