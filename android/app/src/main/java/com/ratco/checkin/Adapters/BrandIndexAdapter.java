package com.ratco.checkin.Adapters;

import android.app.Activity;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.ratco.checkin.Activities.IRManagerActivity;
import com.ratco.checkin.Dialogs.IRTestDialog;
import com.ratco.checkin.R;
import com.ratco.checkin.Classes.IRIndex;
import com.ratco.checkin.Classes.IRManager;

import java.util.List;

public class BrandIndexAdapter extends RecyclerView.Adapter<BrandIndexAdapter.HOLDER> {

    List<IRIndex> indexes;

    String token;
    IRManager manager;

    public BrandIndexAdapter(List<IRIndex> indexes,IRManager manager,String token) {
        this.indexes = indexes;
        this.manager = manager;
        this.token = token;
    }

    @NonNull
    @Override
    public HOLDER onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.ir_index_unit,parent,false);
        return new HOLDER(v);
    }

    @Override
    public void onBindViewHolder(@NonNull HOLDER holder, int position) {
        IRIndex index = indexes.get(position);
        Activity act = (Activity) holder.itemView.getContext();
        IRManagerActivity a = (IRManagerActivity) act;
        holder.name.setText(String.valueOf(index.getIndex()));
        holder.itemView.setOnClickListener(v->{
            a.selectedIndex = index;
            IRManager.index = index;
            new IRTestDialog(a,IRManager.irDevice);
        });
    }

    @Override
    public int getItemCount() {
        return indexes.size();
    }

    public static class HOLDER extends RecyclerView.ViewHolder {
        TextView name;
        public HOLDER(@NonNull View itemView) {
            super(itemView);
            name = itemView.findViewById(R.id.textView83);
        }
    }
}
