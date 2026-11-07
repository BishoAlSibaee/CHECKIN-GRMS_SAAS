package com.ratco.checkin.Adapters;

import android.app.Activity;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ImageView;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.ratco.checkin.Activities.IRManagerActivity;
import com.ratco.checkin.Classes.IRBrand;
import com.ratco.checkin.Classes.IRCategory;
import com.ratco.checkin.Classes.IRManager;
import com.ratco.checkin.Dialogs.WaitDialog;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Interfaces.GetIrCategoryBrandsCallback;
import com.ratco.checkin.R;
import java.util.List;

public class IRCategoryAdapter extends RecyclerView.Adapter<IRCategoryAdapter.Holder> {

    List<IRCategory> categories;
    String token;
    IRManager manager;

    public IRCategoryAdapter(List<IRCategory> categories,IRManager manager,String token) {
        this.categories = categories;
        this.manager = manager;
        this.token = token;
    }

    @NonNull
    @Override
    public Holder onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.ir_category_unit,parent,false);
        return new Holder(v);
    }

    @Override
    public void onBindViewHolder(@NonNull Holder holder, int position) {
        IRCategory cat = categories.get(position);
        holder.name.setText(cat.category_name);
        holder.id.setText(String.valueOf(cat.category_id));
        holder.itemView.setOnClickListener(v -> {
            Activity act = (Activity) holder.itemView.getContext();
            IRManagerActivity a = (IRManagerActivity) act;
            a.selectedCategory = cat;
            IRManager.category = cat;
            if (cat.brands != null) {
                a.showBrands(cat,cat.brands,token);
            }
            else {
                WaitDialog l = new WaitDialog(a);
                manager.getIRCategoryBrands(IRManager.irDevice,a, new GetIrCategoryBrandsCallback() {
                    @Override
                    public void onSuccess(List<IRBrand> brands) {
                        l.stop();
                        cat.brands = brands;
                        a.showBrands(cat,brands,token);
                    }

                    @Override
                    public void onError(String message) {
                        l.stop();
                        new MessageDialog(message,"error",a);
                    }
                });
            }

        });
    }

    @Override
    public int getItemCount() {
        return categories.size();
    }

    public static class Holder extends RecyclerView.ViewHolder {
        TextView name,id;
        ImageView icon;
        public Holder(@NonNull View itemView) {
            super(itemView);
            id = itemView.findViewById(R.id.cat_id);
            name = itemView.findViewById(R.id.textView78);
            //icon = itemView.findViewById(R.id.imageView11);
        }
    }
}
